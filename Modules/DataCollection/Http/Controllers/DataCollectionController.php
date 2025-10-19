<?php

namespace Modules\DataCollection\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\DataCollection\API\DataCollectionResource;
use Modules\DataCollection\Entities\DataCollection;
use Modules\DataCollection\Entities\SystemError;
use Modules\DataCollection\Http\Requests\DataCollectionRequest;
use Modules\DataCollection\Repositories\DataCollectionRepository;
use Modules\Device\Entities\Device;
use Illuminate\Support\Str;
use Modules\Site\Entities\Site;
use Ratchet\Client\Connector;

use Amp\Websocket;
use App\Services\TenantService;
use Modules\Notification\Http\Controllers\NotificationController;
use Carbon\Carbon;
use DateTime;
use Dflydev\DotAccessData\Data;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\Espace\Entities\Espace;
use Modules\Indice\Entities\Indice;
use Modules\Notification\Entities\Notification;
use Modules\Position\Entities\Position;
use Modules\Position\Entities\PositionDevice;
use Modules\Position\Entities\PositionIndice;
use Modules\Position\Entities\Scopes\PositionScope;
use Modules\User\Entities\FcmToken;
use Modules\User\Entities\User;
use Modules\User\Entities\UserHasAccessToModel;
use Modules\Zones\Entities\Zone;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

class DataCollectionController extends Controller
{
    /**
     * @var DataCollectionRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(DataCollectionRepository::class);
    }

    public function iot_device_input(Request $request)
    {
        $input = $request->all();
        try {
            $device_id = $input['device_id'];
            Log::info("Received data from device ID: $device_id with input: " . json_encode($input['valeur']));

            // Fetch the device
            $device = Device::withoutGlobalScope(DeviceScope::class)->findOrFail($device_id);

            if (!$device) {
                return response("Device not found", 404);
            }

            // Check if the device is active or pending else return an error
            if (in_array($device->etat_id, [2, 3])) {
                return response("Cannot send data, Authenticate first", 400);
            }
            // Check if the token is provided and matches the device token
            if (!isset($input['token']) || $device->token !== $input['token']) {
                return response("Invalid Token, authenticate again", 403);
            }

            // Check if the data received from EW-500
            if (isset($input['device_name'])) {
                // Check if the device name is provided and matches the device designation
                $device = Device::withoutGlobalScope(DeviceScope::class)
                    // Find the device by parent_id and designation
                    ->where('parent_id', $device_id)
                    ->where('designation', strtolower($input['device_name']))
                    ->first();
                $device_id = $device->id;
                if (isset($input['image']) && $input['image'] != null) {
                    $tenantName = TenantService::getTenant()->name;
                    $tenantId = TenantService::getTenant()->id;
                    $ext = $input['image']->getClientOriginalExtension();
                    $ext = $ext ?: 'jpg';
                    $directory = $tenantName;
                    $imagePath = $tenantName . '_' . $tenantId . '_' . date('YmdHis') . '.' . $ext;
                    Log::info("Image Path : " . $imagePath);
                    $filePath = $input['image']->storeAs($directory, $imagePath, 'private');
                    Log::info("Stored Image : " . $filePath . " in storage");
                    if ($filePath) {
                        echo "File uploaded successfully: " . $filePath;
                    } else {
                        return response()->json(['message' => 'File upload failed.'], 500);
                    }
                }
            }

            // check and handle the format of "valeur"
            if (isset($input['valeur'])) {
                if (is_string($input['valeur'])) {
                    // if "valeur" is a string, decode it
                    $values = json_decode($input['valeur']);
                } else {
                    // if "valeur" is an array or object, use it directly
                    $values = $input['valeur'];
                }
            } else {
                // else, if "valeur" is not provided, initialize it as an empty object
                $values = json_encode(new \stdClass());
            }
            $current_position_id = null;
            // Fetch the position id of the attached device
            $position = PositionDevice::where('device_id', $device_id)
                ->whereNull('date_fin')
                ->first();

            //TODO: waiting for the client response to decide whether to use the position_id from the input or the one from the attached device or store it in system errors
            if ($position) {
                $current_position_id = $position->position_id;
            }

            //save the created at data same as the recieved data
            $created_at = isset($input['created_at']) ? Carbon::parse($input['created_at']) : now();
            // Check if any value in "valeur" is null
            $data = null;
            foreach ($values as $key => $value) {
                // Check if the value is null or "Disconnected"
                if (is_null($value) || $value == "Disconnected") {
                    // Create a new system error
                    $systemError = SystemError::create([
                        'device_id' => $device_id,
                        'position_id' => $current_position_id,
                        'valeur' => json_encode($values),
                        'type' => $device->type,
                        'message' => "The $device->type <{$device->designation}> is unreachable",
                        'type_error' => 'availability',
                    ]);
                    // Send notifications to users with access to the device
                    $this->sendNotifications($device_id, $systemError->message, $created_at, $systemError->id, null, true);

                    return response("The $device->type <{$device->designation}> is unreachable", 200);
                } else  if ($value == "Connected") {
                    // Create a new system error
                    $systemError = SystemError::create([
                        'device_id' => $device_id,
                        'position_id' => $current_position_id,
                        'valeur' => json_encode($values),
                        'type' => $device->type,
                        'message' => "The $device->type <{$device->designation}> is connected again",
                        'type_error' => 'availability',
                    ]);
                    $this->sendNotifications($device_id, $systemError->message, $created_at, $systemError->id, null, true);

                    return response("The $device->type <{$device->designation}> is connected again", 200);
                } else  if (strtolower($key) === 'temperature' && is_numeric($value) && $value > 60) {
                    // Create a new system error
                    $formattedValue = is_numeric($value) ? round((float)$value, 2) : $value;
                    Log::info("Formatted value for key {$key}: {$formattedValue}");
                    $jsonValue = json_encode([$key => $formattedValue], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);

                    $systemError = SystemError::create([
                        'device_id' => $device_id,
                        'position_id' => $current_position_id,
                        'valeur' => $jsonValue,
                        'type' => $device->type,
                        'message' => "The $device->type <{$device->designation}> sent unreal temperature",
                        'type_error' => 'system_error',
                    ]);
                    return response("The $device->type <{$device->designation}> sent unreal temperature", 200);
                } else {
                    // Attempt to find the Indice by code
                    $indice = Indice::where('code', $key)->first();
                    if ($indice->isAI && (!isset($input['image']) || $input['image'] == null)) {
                        $systemError = SystemError::create([
                            'device_id' => $device_id,
                            'position_id' => $current_position_id,
                            'valeur' => json_encode($values),
                            'type' => $device->type,
                            'message' => "The $device->type <{$device->designation}> has a problem with the image",
                            'type_error' => 'system_error',
                            'created_at' => $created_at,
                        ]);
                        $this->sendNotifications($device_id, $systemError->message, $created_at, $systemError->id, null, true);
                        return response("The $device->type <{$device->designation}> has a problem with the image", 200);
                    }

                    if ($indice) {
                        $indice_id = $indice->id;
                    } else {
                        Log::info("No Indice found for code: {$key}");
                        $indice_id = null;
                    }

                    // store each value in a separate row in the database
                    $formattedValue = is_numeric($value) ? round((float)$value, 2) : $value;
                    Log::info("Formatted value for key {$key}: {$formattedValue}");
                    $jsonValue = json_encode([$key => $formattedValue], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
                    Log::info("JSON value for key {$key}: {$jsonValue}");
                    $data = DataCollection::create([
                        'device_id' => $device_id,
                        'position_id' => $current_position_id,
                        'zone_id' => $input['zone_id'] ?? null,
                        'valeur' => $jsonValue,
                        'video' => $videoPath ?? null,
                        'image' => $imagePath ?? null,
                        'level' => 0,
                        'indice_id' => $indice_id,
                        'created_at' => $created_at,
                    ]);

                    Log::info("Data sent and stored successfully : $data");
                }
            }
            $alert_message = "";
            $current_position = Position::withoutGlobalScope(PositionScope::class)->find($current_position_id);
            if ($current_position != null) {
                $current_position_name = $current_position->designation;
                $alert_message = $this->checkPositionIndices($current_position_id, $values, $device, $current_position_name);
            }

            if (!empty($alert_message)) {
                $this->sendNotifications($device_id, $alert_message, $created_at, null, $data->id,);
                $data->update(['level' => 1]);
                return response("Alert sent : $alert_message", 200);
            }
            return response("Data sent and stored successfully", 200);
        } catch (\Exception $e) {
            Log::error("ERROR: " . $e->getMessage());
            return response("An error occurred: " . $e->getMessage(), 500);
        }
    }
    public function moveImages()
    {
        $messages = [];
        $devices = Device::withoutGlobalScope(DeviceScope::class)->get();

        foreach ($devices as $device) {
            $destinationFolder = ($device->parent_id == 202505021146) ? 'segula' : 'demo';
            $sourcePath = public_path("dataCollection/alerts/images/{$device->image}");
            $destinationPath = storage_path("app/private/{$destinationFolder}/{$device->image}");

            try {
                if (File::exists($sourcePath)) {
                    File::ensureDirectoryExists(dirname($destinationPath));
                    File::move($sourcePath, $destinationPath);
                    $messages[] = [
                        'message' => "Image {$device->image} déplacée avec succès vers {$destinationFolder}.",
                        'url' => Storage::url("private/{$destinationFolder}/{$device->image}")
                    ];
                } else {
                    $messages[] = [
                        'message' => "Image {$device->image} non trouvée dans le dossier source.",
                        'url' => null
                    ];
                }
            } catch (\Exception $e) {
                // Capturer les erreurs lors du déplacement des fichiers
                $messages[] = [
                    'message' => "Erreur lors du déplacement de l'image {$device->image} : " . $e->getMessage(),
                    'url' => null
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'results' => $messages
        ]);
    }
    private function checkPositionIndices($position_id, $values, $device, $current_position_name)
    {
        $alerts = [];
        $alert_message = "";

        foreach ($values as $key => $value) {
            $indice = Indice::whereRaw('LOWER(code) = ?', [strtolower($key)])->first();

            if ($indice) {
                $position_indice = PositionIndice::where('position_id', $position_id)
                    ->where('indice_id', $indice->id)
                    ->first();

                if ($position_indice) {
                    $min = $position_indice->min_val;
                    $max = $position_indice->max_val;

                    if (is_null($min) || is_null($max)) {
                        $alerts[] = "Alert in $indice->designation: $value";
                    } elseif ($value < $min || $value > $max) {
                        $alerts[] = "{$indice->designation}: $value (Range: $min - $max)";
                    }
                }
            }
        }
        if (!empty($alerts)) {
            $alert_message = "$device->designation in $current_position_name :\n";
            foreach ($alerts as $alert) {
                $alert_message .= "- $alert\n";
            }
        }
        return $alert_message;
    }
    private function sendNotifications($device_id, $alert_message, $created_at, $system_error_id = null, $data_collection_id = null, $forAdminOnly = false)
    {
        $users = UserHasAccessToModel::where("accessible_type", Device::class)
            ->where("accessible_id", $device_id)
            ->pluck('user_id');

        $now = now();
        $shouldSendPush = $created_at->diffInHours($now) < 2;
        Log::alert('shouldSendPush: ' . $shouldSendPush);

        foreach ($users as $user_id) {
            $tokens = [];

            if ($forAdminOnly) {
                $user = User::findOrFail($user_id);
                if ($user->HasRole('admin')) {
                    $tokens = FcmToken::where('user_id', $user_id)->pluck('fcm_token')->toArray();
                }
            } else {
                $tokens = FcmToken::where('user_id', $user_id)->pluck('fcm_token')->toArray();
            }

            // Create notification record (always)
            $notification = Notification::create([
                'title' => 'Critical Alert',
                'body' => $alert_message,
                'device_id' => $device_id,
                'user_id' => $user_id,
                'system_error_id' => $system_error_id,
                'data_collection_id' => $data_collection_id,
                'created_at' => $created_at,
            ]);

            // Only send push if it's recent (< 2 hours)
            if ($shouldSendPush) {
                Log::alert("Notification for user {$user_id} is smaller than 2 hours.");

                foreach ($tokens as $token) {
                    NotificationController::sendNotification(
                        $token,
                        "Critical Alert",
                        $alert_message,
                        $device_id,
                        $notification->id
                    );
                }
            } else {
                Log::alert("Notification for user {$user_id} is older than 2 hours. Only saved in DB, not pushed.");
            }
        }
    }
    public function updateFalsePositive($id, Request $request)
    {
        $dataCollection = DataCollection::with('device')->find($id);
        if (!$dataCollection) {
            return response()->json(['error' => 'Data collection not found'], 404);
        }
        $valeur = json_decode($dataCollection->valeur, true);
        if (!$valeur || !is_array($valeur)) {
            return response()->json(['error' => 'Invalid JSON format'], 400);
        }
        $key = $request->input('key');
        $newValue = $request->input('value');
        if (!array_key_exists($key, $valeur)) {
            return response()->json(['error' => "Key '$key' not found in JSON"], 404);
        }
        $valeur[$key] = $newValue;
        $dataCollection->valeur = json_encode($valeur, JSON_UNESCAPED_UNICODE);
        $dataCollection->falsePositive = $request->input('falsePositive');
        $dataCollection->confirmedValue = $request->input('confirmedValue');
        if ($request->input('falsePositive') === true) {
            $dataCollection->falsePositive = true;
            $dataCollection->confirmedValue = false;
        }
        if ($request->input('confirmedValue') === true) {
            $dataCollection->falsePositive = false;
            $dataCollection->confirmedValue = true;
        }
        $dataCollection->save();

        // Transform the data for response
        $transformedValeur = [];
        $valeurWithCode = [];

        foreach ($valeur as $originalKey => $value) {
            $indice = Indice::whereRaw('LOWER(code) = ?', [strtolower($originalKey)])->first();
            if ($indice) {
                // Store transformed keys in `valeur`
                $transformedValeur[$indice->designation] = $value;
                // Store original codes in `valeurWithCode`
                $valeurWithCode[$indice->code] = $value;
            } else {
                $transformedValeur[$originalKey] = $value;
                $valeurWithCode[$originalKey] = $value;
            }
        }
        $dataCollection->valeur = json_encode($transformedValeur);
        $dataCollection->valeurWithCode = json_encode($valeurWithCode);

        return response()->json([
            'message' => 'Value updated successfully',
            'updated_value' => $dataCollection,
        ]);
    }
    public function index(Request $request)
    {
        try {
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if ($request->input('sortBy')) {
                $sortBy = explode('-', $request->input('sortBy'))[0];
                $orderBy = explode('-', $request->input('sortBy'))[1];
            }
            $data =  $this->repo->allQuery()
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('valeur', 'like', '%' . $request->filter . '%');
                    }
                )
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate(
                    $request->input('perPage') ?? config('constants.pagination'),
                );

            return $data;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function all(Request $request)
    {
        $request->merge(["perPage" => 0]);
        $data = $this->index($request);
        return $data;
    }
    public function store(DataCollectionRequest $request)
    {
        $input = $request->all();
        $input = $request->validated();
        try {
            $inputs_data_collection = [
                'device_serial_number' => $input['device_serial_number'],
                'ip' => $input['ip'],
                'date_event' => $input['date_event'],
                'indice_id' => $input['indice_id'],
                'capteur_id' => $input['capteur_id'],
                'position_id' => $input['position_id'],
                'valeur' => $input['valeur']
            ];
            $inputs_data_collection['created_by'] = auth()->id();
            if (isset($input['image'])) {
                $imageName = str_replace(' ', '_', $input['device_serial_number']);
                $extension = $input['image']->getClientOriginalExtension();
                $fileName = 'image_' . date('YmdHis') . '_' . $imageName . '.' . $extension;
                $path = 'dataCollection/images/';
                $input['image']->move($path, $fileName);
                $inputs_data_collection['image'] = $path . $fileName;
            }
            if (isset($input['video'])) {
                $videofileName = $request->video->getClientOriginalName();
                $filePath = 'videos/' . $videofileName;
                $isFileUploaded = Storage::disk('public')->put($filePath, file_get_contents($request->video));

                // File URL to access the video in frontend
                $url = Storage::disk('public')->url($filePath); // todo check if user needs url or filepath is enough

                if ($isFileUploaded) {
                    $inputs_data_collection['video'] = $filePath;
                    Log::info("Stored Video : " . $filePath . " in storage");
                    Log::info("Public URL of video : " . $url);
                }
            }
            $data = $this->repo->create($inputs_data_collection);
            event(new \App\Events\DataEvent($data));
            return $this->repo->passViewAfterCreated($data, 'datacollection');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    // Return the latest data for each device in that position
    public function latestForDevices(Request $request)
    {
        try {
            $deviceSerials = $request['devices_serials'];
            $groups = DataCollection::whereIn('device_serial_number', $deviceSerials)->orderBy('created_at', 'desc')->get();
            return $groups;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function dataSentByDevice(int $id)
    {
        try {
            $devices = Device::findOrFail($id)->data_collection()->orderBy('created_at')->get();
            return $devices;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function getAlerts(Request $request)
    {
        try {
            $query = DataCollection::query()
                ->whereNotNull('level')
                ->whereHas('device')      // Filters out rows with no accessible device
                ->whereHas('position')    // Same for position
                ->with(['device', 'position']) // Safe to load now
                ->get();

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereDate('created_at', '>=', $request->start_date)
                    ->whereDate('created_at', '<=', $request->end_date);
            }

            if ($request->filled('device_id')) {
                $query->where('device_id', $request->device_id);
            }

            if ($request->filled('position_id')) {
                $query->where('position_id', $request->position_id);
            }

            if ($request->filled('espace_id')) {
                $positions = Position::where('espace_id', $request->espace_id)->pluck('id');
                $query->whereIn('position_id', $positions);
            }

            if ($request->filled('site_id')) {
                $espaces = Espace::where('site_id', $request->site_id)->pluck('id');
                $positions = Position::whereIn('espace_id', $espaces)->pluck('id');
                $query->whereIn('position_id', $positions);
            }

            $alerts = $query->with('device')->orderBy('created_at', 'desc')->paginate(5);
            return $alerts;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function getDataCollections(Request $request)
    {
        try {

            $perPage = $request->filled('perPage') ? $request->perPage : 10;
            $query = DataCollection::with(['device', 'indice'])->orderBy('created_at', 'desc');

            if ($request->filled('level')) {
                $query->where('level', $request->level);
            }

            if ($request->filled('device_id')) {
                $query->where('device_id', (int) $request->device_id);
            }

            if ($request->filled('indice_id')) {
                $indice = Indice::findOrFail($request->indice_id);

                // Trim whitespace and remove newlines
                $code = trim($indice->code);

                // Escape double quotes inside the code
                $code = str_replace('"', '\"', $code);

                $query->whereRaw("
                    JSON_VALID(valeur)
                    AND JSON_CONTAINS_PATH(valeur, 'one', '$.\"{$code}\"')
                ");
            }

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $startDate = Carbon::parse($request->start_date)->startOfDay();
                $endDate = Carbon::parse($request->end_date)->endOfDay();
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }

            if ($request->filled('type')) {
                $type = strtolower($request->type);

                if ($type === 'iot') {
                    $indiceIds = Indice::where('isAI', 0)->pluck('id')->map(fn($id) => (string)$id);
                    $query->whereIn('indice_id', $indiceIds);
                } elseif ($type === 'ai') {
                    $indiceIds = Indice::where('isAI', 1)->pluck('id')->map(fn($id) => (string)$id);
                    $query->whereIn('indice_id', $indiceIds);
                }
            }

            // Récupération des données paginées
            $data = $query->paginate($perPage);

            // Transformation des données pour renommer les clés JSON
            $data->getCollection()->transform(function ($item) {
                if (isset($item->valeur)) {
                    $valeur = json_decode($item->valeur, true);
                    $valeurWithCode = []; // Stocke les données en gardant les codes d'origine

                    if (is_array($valeur)) {
                        foreach ($valeur as $key => $value) {
                            $indice = Indice::whereRaw('LOWER(code) = ?', [strtolower($key)])->first();
                            if ($indice) {
                                // Remplacement par la désignation pour `valeur`
                                $valeur[$indice->designation] = $value;
                                unset($valeur[$key]);

                                // Stockage dans `valeurWithCode` en conservant le code d'origine
                                $valeurWithCode[$indice->code] = $value;
                            } else {
                                // Si aucun indice trouvé, on conserve la valeur originale
                                $valeurWithCode[$key] = $value;
                            }
                        }
                    }

                    $item->valeur = json_encode($valeur);
                    $item->valeurWithCode = json_encode($valeurWithCode);
                }
                return $item;
            });
            return $data;
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    //api for client demo senegal
    public function getDataCollectionsForDemo(Request $request)
    {
        try {

            $perPage = $request->filled('perPage') ? $request->perPage : 10;
            $query = DataCollection::with('device')
                ->whereIn('device_id', [202412190010, 20250410000001])
                ->orderBy('created_at', 'desc');
            if ($request->filled('indice_id')) {
                $indice = Indice::findOrFail($request->indice_id);

                // Trim whitespace and remove newlines
                $code = trim($indice->code);

                // Escape double quotes inside the code
                $code = str_replace('"', '\"', $code);

                $query->whereRaw("
                    JSON_VALID(valeur)
                    AND JSON_CONTAINS_PATH(valeur, 'one', '$.\"{$code}\"')
                ");
            }

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
            }

            // Récupération des données paginées
            $data = $query->paginate($perPage);

            // Transformation des données pour renommer les clés JSON
            $data->getCollection()->transform(function ($item) {
                if (isset($item->valeur)) {
                    $valeur = json_decode($item->valeur, true);
                    $valeurWithCode = []; // Stocke les données en gardant les codes d'origine

                    if (is_array($valeur)) {
                        foreach ($valeur as $key => $value) {
                            $indice = Indice::whereRaw('LOWER(code) = ?', [strtolower($key)])->first();
                            if ($indice) {
                                // Remplacement par la désignation pour `valeur`
                                $valeur[$indice->designation] = $value;
                                unset($valeur[$key]);

                                // Stockage dans `valeurWithCode` en conservant le code d'origine
                                $valeurWithCode[$indice->code] = $value;
                            } else {
                                // Si aucun indice trouvé, on conserve la valeur originale
                                $valeurWithCode[$key] = $value;
                            }
                        }
                    }

                    $item->valeur = json_encode($valeur);
                    $item->valeurWithCode = json_encode($valeurWithCode);
                }
                return $item;
            });
            return $data;
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function getAlertsByDate()
    {
        try {
            $alerts = DB::select('
                select DATE(created_at) as day, count(*) as alerts From data_collection
                where level is not null
                Group by day
                ORDER BY day;
                ');

            return $alerts;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function getDataForAlertsChartGroupedByLevel()
    {
        try {
            $alerts = DB::select('
                select DATE(created_at) as day, count(*) as alerts,
                Case data_collection.level
                    WHEN "1" THEN "CRITICAL"
                    WHEN "2" THEN "WARNING"
                    WHEN "3" THEN "IMPORTANT"
                    WHEN "4" THEN "INFO"
                    END as level
                From data_collection
                where level is not null
                Group by level, day
                ORDER BY day;
            ');

            return $alerts;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function getAlert($id)
    {
        try {
            $alert = DataCollection::where('id', $id)->with('device')->first();
            return $alert;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function getAlertsCount()
    {
        try {
            $alertsCount = DataCollection::whereNotNull('level')->get()->count();
            return $alertsCount;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function dataForSites()
    {
        try {
            $alertsGroups = DB::select('
                select `site`.`id` AS site_id ,`espace`.`id` as espace_id ,`position_has_device`.`position_id`, `data_collection`.`device_id`, count(*) as data_collections
                from `data_collection`
                inner join `device` on `data_collection`.`device_id` = `device`.`id`
                inner join `position_has_device` on `device`.`id` = `position_has_device`.`device_id`
                inner join `position` on `position_has_device`.`position_id` = `position`.`id`
                inner join `espace` on `position`.`espace_id` = `espace`.`id`
                inner join `site` on `espace`.`site_id` = `site`.`id`

                where `position_has_device`.`date_fin` is null AND `data_collection`.`level` is not null
                group by `data_collection`.`device_id`, `position_has_device`.`position_id`;
            ');

            $dataCollectionGroups = DB::select('
                select `site`.`id` AS site_id ,`espace`.`id` as espace_id ,`position_has_device`.`position_id`, `data_collection`.`device_id`, count(*) as data_collections
                from `data_collection`
                inner join `device` on `data_collection`.`device_id` = `device`.`id`
                inner join `position_has_device` on `device`.`id` = `position_has_device`.`device_id`
                inner join `position` on `position_has_device`.`position_id` = `position`.`id`
                inner join `espace` on `position`.`espace_id` = `espace`.`id`
                inner join `site` on `espace`.`site_id` = `site`.`id`

                where `position_has_device`.`date_fin` is null
                group by `data_collection`.`device_id`, `position_has_device`.`position_id`;
            ');

            return [$alertsGroups, $dataCollectionGroups];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function dataDetailsForSites()
    {
        try {
            $alertsBySite = DB::select('
            select `site`.`id` AS site_id, `site`.`designation`,`espace`.`id` as espace_id, `espace`.`designation` , `data_collection`.`device_id`, `data_collection`.`level`, `data_collection`.`valeur`, `data_collection`.`created_at`
            from `data_collection`
            inner join `device` on `data_collection`.`device_id` = `device`.`id`
            inner join `position_has_device` on `device`.`id` = `position_has_device`.`device_id`
            inner join `position` on `position_has_device`.`position_id` = `position`.`id`
            inner join `espace` on `position`.`espace_id` = `espace`.`id`
            inner join `site` on `espace`.`site_id` = `site`.`id`

            where `position_has_device`.`date_fin` is null AND `data_collection`.`level` is not null;
            ');
            return $alertsBySite;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function count()
    {
        try {
            $count = DataCollection::all()->count();
            return $count;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function clearAlert(Request $request)
    {
        $input = $request->all();
        try {
            if (isset($input['id'])) {
                $alert = DataCollection::findOrFail($input['id'])->delete();
                return $alert;
            } else {
                return "Error : id is required";
            }
        } catch (\Exception $e) {
            return $e->getMEssage();
        }
    }
    public function getVideo($id)
    {
        try {
            $video = DataCollection::where('id', $id)->get('video');
            dd($video);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
    public function show($id)
    {
        return new DataCollectionResource(
            $this->repo->find(
                $id
            )
        );
    }
    public function update(DataCollectionRequest $request)
    {
        $input = $request->all();
        $input = $request->validated();
        try {
            $inputs_data_collection = ['device_serial_number' => $input['device_serial_number'], 'ip' => $input['ip'], 'date_event' => $input['date_event'], 'indice_id' => $input['indice_id'], 'capteur_id' => $input['capteur_id'], 'position_id' => $input['position_id'], 'valeur' => $input['valeur']];
            $inputs_data_collection['updated_by'] = auth()->id();
            if ($input['image']) {
                $imageName = str_replace(' ', '_', $input['device_serial_number']);
                $extension = $input['image']->getClientOriginalExtension();
                $fileName = 'image_' . date('YmdHis') . '_' . $imageName . '.' . $extension;
                $path = 'dataCollection/images/';
                $input['image']->move($path, $fileName);
                $inputs_data_collection['image'] = $path . $fileName;
            }
            $data = $this->repo->update($inputs_data_collection, $request['id']);
            event(new \App\Events\DataEvent($data));
            return $this->repo->passViewAfterUpdated($data, 'datacollection');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function destroy(int $id): JsonResponse
    {
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'datacollection');
    }
    public function statByDeviceIndice(Request $request)
    {
        try {
            $request->validate([
                "device" => "required|integer",
                "indice" => "required|string",
                "period" => "required|integer|min:1",
            ]);

            $indice = Str::lower($request->indice);
            $period = $request->period;

            $indiceValue = Indice::withoutGlobalScopes()->where('code', $indice)->first();
            if (!$indiceValue) {
                return response()->json(['error' => "Indice non trouvé."], 404);
            }

            $startDate = Carbon::now()->subDays($period)->startOfDay();
            $endDate = Carbon::now()->endOfDay();

            $dataQuery = DataCollection::withoutGlobalScopes()->selectRaw("
                id,
                JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS raw_data,
                created_at,
                DATE(created_at) AS day
            ")
                ->where('device_id', $request->device)
                ->whereNotNull(DB::raw("JSON_EXTRACT(valeur, '$." . $indice . "')"))
                ->whereBetween(DB::raw('DATE(created_at)'), [$startDate->toDateString(), $endDate->toDateString()]);

            if ($period == 1) {
                $data = $dataQuery->orderBy('created_at')->get();
            } elseif ($period == 5) {
                $data = [];
                $dailyData = DataCollection::withoutGlobalScopes()->selectRaw("
                    DATE(created_at) AS day,
                    MAX(CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))) AS max_value,
                    MIN(CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))) AS min_value,
                    AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))) AS avg_value
                ")
                    ->where('device_id', $request->device)
                    ->whereNotNull(DB::raw("JSON_EXTRACT(valeur, '$." . $indice . "')"))
                    ->whereBetween(DB::raw('DATE(created_at)'), [$startDate->toDateString(), $endDate->toDateString()])
                    ->groupBy('day')
                    ->orderBy('day')
                    ->get();

                foreach ($dailyData as $item) {
                    // Include max value with the day timestamp
                    $data[] = [
                        'id' => null,  // No specific ID for this entry
                        'data' => number_format($item->max_value, 2),
                        'created_at' => Carbon::parse($item->day)->startOfDay(),
                    ];

                    // Include min value with the day timestamp
                    $data[] = [
                        'id' => null,
                        'data' => number_format($item->min_value, 2),
                        'created_at' => Carbon::parse($item->day)->endOfDay(),
                    ];

                    // Fetch 3 random values close to the average
                    $randomValues = DataCollection::withoutGlobalScopes()->selectRaw("
                        id, JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS raw_data, created_at
                    ")
                        ->where('device_id', $request->device)
                        ->whereNotNull(DB::raw("JSON_EXTRACT(valeur, '$." . $indice . "')"))
                        ->where(DB::raw("DATE(created_at)"), $item->day)
                        ->whereBetween(DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))"), [$item->avg_value * 0.95, $item->avg_value * 1.05])
                        ->inRandomOrder()
                        ->limit(3)
                        ->get();

                    foreach ($randomValues as $value) {
                        $data[] = [
                            'id' => $value->id ?? null,
                            'data' => is_numeric($value->raw_data) ? number_format($value->raw_data, 2) : $value->raw_data,
                            'created_at' => $value->created_at,
                        ];
                    }
                }
            } elseif ($period == 30) {
                $data = [];
                $dailyData = DataCollection::withoutGlobalScopes()->selectRaw("
                    DATE(created_at) AS day,
                    MAX(CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))) AS max_value,
                    MIN(CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))) AS min_value,
                    AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))) AS avg_value
                ")
                    ->where('device_id', $request->device)
                    ->whereNotNull(DB::raw("JSON_EXTRACT(valeur, '$." . $indice . "')"))
                    ->whereBetween(DB::raw('DATE(created_at)'), [$startDate->toDateString(), $endDate->toDateString()])
                    ->groupBy('day')
                    ->orderBy('day')
                    ->get();

                foreach ($dailyData as $item) {
                    // Include max value with the day timestamp
                    $data[] = [
                        'id' => null,
                        'data' => number_format($item->max_value, 2),
                        'created_at' => $item->day,
                    ];

                    // Include min value with the day timestamp
                    $data[] = [
                        'id' => null,
                        'data' => number_format($item->min_value, 2),
                        'created_at' => $item->day,
                    ];

                    // Fetch 6 random values close to the average
                    $randomValues = DataCollection::withoutGlobalScopes()->selectRaw("
                        id, JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS raw_data, created_at
                    ")
                        ->where('device_id', $request->device)
                        ->whereNotNull(DB::raw("JSON_EXTRACT(valeur, '$." . $indice . "')"))
                        ->where(DB::raw("DATE(created_at)"), $item->day)
                        ->whereBetween(DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(valeur, '$." . $indice . "')) AS DECIMAL(10,2))"), [$item->avg_value * 0.95, $item->avg_value * 1.05])
                        ->inRandomOrder()
                        ->limit(6)
                        ->get();

                    foreach ($randomValues as $value) {
                        $data[] = [
                            'id' => $value->id ?? null,
                            'data' => is_numeric($value->raw_data) ? number_format($value->raw_data, 2) : $value->raw_data,
                            'created_at' => $value->created_at,
                        ];
                    }
                }
            }

            if ($indiceValue->valeur) {
                $request->validate([
                    "device" => "required|integer",
                    "indice" => "required|string",
                    "period" => "required|integer|min:1",
                ]);

                // Normalisation de l'indice en minuscule
                $indice = $request->indice;
                $period = $request->period;

                // Vérifier si l'indice existe
                $indiceValue = Indice::withoutGlobalScopes()->where('code', $indice)->first();
                if (!$indiceValue) {
                    return response()->json(['error' => "Indice non trouvé."], 404);
                }

                // Définition des dates de début et de fin
                $startDate = Carbon::now()->subDays($period)->startOfDay();
                $endDate = Carbon::now()->endOfDay();

                // Détermination de l'intervalle
                $interval = match (true) {
                    $indiceValue->valeur == 1 => null, // Valeur == 1 -> Pas d'intervalle défini (à ajuster selon besoin)
                    $period <= 1 => 1, // Regroupement par heure
                    $period <= 5 => 3, // Regroupement par 3 heures
                    $period <= 30 => 5, // Regroupement par 5 heures
                    default => 1,
                };

                // Récupération des données
                $data = DataCollection::withoutGlobalScopes()->select(
                    'id',
                    DB::raw("COALESCE(JSON_EXTRACT(valeur, '$." . $indice . "'), NULL) AS raw_data"),
                    DB::raw("DATE_ADD(created_at, INTERVAL 1 HOUR) as created_at") // Ajustement de fuseau horaire
                )
                    ->where('device_id', $request->device)
                    ->whereNotNull(DB::raw("JSON_EXTRACT(valeur, '$." . $indice . "')"))
                    ->whereBetween(DB::raw('DATE(created_at)'), [$startDate->toDateString(), $endDate->toDateString()])
                    ->when($interval, function ($query) use ($interval) {
                        return $query->groupBy(DB::raw("FLOOR(HOUR(created_at) / $interval), DATE(created_at)"));
                    })
                    ->orderBy('created_at')
                    ->get();

                // Transformation des données
                $transformedData = $data->map(function ($item) {
                    $rawData = json_decode($item->raw_data, true);

                    $formattedData = match (true) {
                        is_numeric($rawData) => number_format((float)$rawData, 2),
                        (string)$rawData === "on" => 1,
                        (string)$rawData === "off" => 0,
                        default => null,
                    };

                    return [
                        'id' => $item->id,
                        'data' => $formattedData,
                        'created_at' =>  $item->created_at,
                    ];
                });
            } else {
                if ($period == 1) {
                    $transformedData = $data->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'data' =>  number_format((float)$item->raw_data, 2),
                            'created_at' =>  $item->created_at,
                        ];
                    });
                } else {
                    $transformedData = collect($data)->map(function ($item) {
                        return [
                            'id' => $item['id'],
                            'data' => $item['data'],
                            'created_at' =>  $item['created_at'],
                        ];
                    });
                }
            }

            return response()->json($transformedData);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    //old api version for period , temporary for mobile app use !
    public function statByDeviceIndice_api(Request $request)
    {
        try {
            $request->validate([
                "device" => "required|integer",
                "indice" => "required",
                "years" => "required|array",
                "days" => "required|array",
            ]);
            $request['indice'] = Str::lower($request->indice);
            if (true) {
                $data = DataCollection::select('id', DB::raw("SUBSTRING(JSON_VALUE(valeur, '$." . $request->indice . "'),1,5) AS data"), 'created_at')
                    ->where('device_id', $request->device)
                    ->whereRaw("JSON_VALUE(valeur, '$." . $request->indice . "') IS NOT NULL")
                    ->where(DB::raw('DATE(created_at)'), ">=", Carbon::parse($request->days[0])->toDateString())
                    ->where(DB::raw('DATE(created_at)'), "<=", Carbon::parse($request->days[1])->toDateString())
                    ->get();

                Log::debug([(new DateTime($request->days[0]))->format('Y-m-d') . ' 00:00:00', (new DateTime($request->days[1]))->format('Y-m-d') . ' 23:59:59']);
                Log::debug("Using Carbon : v");
                Log::debug([Carbon::parse($request->days[0])->toDateString(), Carbon::parse($request->days[1])->toDateString()]);
                return $data;
            }
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function getAlertsByEspace(Request $request)
    {
        $query = Espace::whereNull('deleted_at')->with(['positions.devices.data_collection' => function ($query) use ($request) {
            if ($request->start_date && $request->end_date) {
                $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
            }
        }]);
        if ($request->espace_id) {
            $query->where('id', $request->espace_id);
        }

        $espaces = $query->get()->map(function ($espace) {
            $datacollectionsCount = $espace->positions->flatMap(function ($position) {
                return $position->devices->flatMap(function ($device) {
                    return $device->data_collection;
                });
            })->count();

            return [
                'day' => $espace->designation,
                'alerts' => $datacollectionsCount,
            ];
        });

        return response()->json($espaces);
    }
    public function getAlertsBySites(Request $request)
    {
        $query = Site::whereNull('deleted_at')->with(['espaces.positions.devices.data_collection' => function ($query) use ($request) {
            if ($request->start_date && $request->end_date) {
                $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
            }
        }]);

        if ($request->site_id) {
            $query->where('id', $request->site_id);
        }

        $sites = $query->get()->map(function ($site) {
            $datacollectionsCount = $site->espaces->flatMap(function ($espace) {
                return $espace->positions->flatMap(function ($position) {
                    return $position->devices->flatMap(function ($device) {
                        return $device->data_collection;
                    });
                });
            })->count();

            return [
                'day' => $site->designation,
                'alerts' => $datacollectionsCount,
            ];
        });

        return response()->json($sites);
    }
    public function getAlertsByDevicesOverTime(Request $request)
    {
        $query = Device::whereNull('deleted_at')->with(['data_collection' => function ($query) use ($request) {
            if ($request->start_date && $request->end_date) {
                $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
            }
        }]);
        if ($request->device_id) {
            $query->where('id', $request->device_id);
        }
        $devices = $query->get();
        // Adapter le format de sortie
        $result = [];
        foreach ($devices as $device) {
            $groupedData = $device->data_collection
                ->groupBy(function ($data) {
                    return $data->created_at->format('Y-m-d H:i');
                });

            foreach ($groupedData as $time => $group) {
                $result[] = [
                    'indice' => $device->designation,
                    'alerts' => $group->count(),
                    'day' => $time,
                ];
            }
        }
        return response()->json($result);
    }
    public function getAlertsByPositionsOverTime(Request $request)
    {
        $query = Position::whereNull('deleted_at')->with(['devices.data_collection' => function ($query) use ($request) {
            // Appliquer le filtre de date
            if ($request->start_date && $request->end_date) {
                $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
            }
        }]);

        // Filtrer par position_id si spécifié dans la requête
        if ($request->position_id) {
            $query->where('id', $request->position_id);
        }
        // Récupérer et transformer les données
        $data = $query->get()->flatMap(function ($position) {
            return $position->devices->flatMap(function ($device) use ($position) {
                return $device->data_collection
                    ->groupBy(function ($dataCollection) {
                        return $dataCollection->created_at->format('Y-m-d H:i'); // Grouper par intervalle
                    })
                    ->map(function ($group, $interval) use ($position) {
                        return [
                            'day' => $interval, // Intervalle de temps
                            'alerts' => $group->count(), // Nombre d'alertes dans cet intervalle
                            'indice' => $position->designation, // Nom de la position
                        ];
                    });
            });
        });
        return response()->json($data->values());
    }
    public function getAlertsByIndicesOverTime(Request $request)
    {
        $indices = Indice::all();
        $query = DB::table('data_collection')
            ->select(
                DB::raw("JSON_KEYS(valeur) as indices"),
                DB::raw("COUNT(*) as alert_count"),
                DB::raw("FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(created_at) / 300) * 300, '%Y-%m-%d %H:%i') as time_interval")
            )
            ->whereBetween('created_at', [$request->start_date, $request->end_date]);

        if ($request->indice_id) {
            $indice = Indice::find($request->indice_id);
            if ($indice) {
                $query->whereRaw("JSON_CONTAINS_PATH(valeur, 'one', '$.\"{$indice->designation}\"')");
            }
        }

        $data = $query->groupBy('time_interval', 'indices')->get();
        $result = [];
        foreach ($indices as $indice) {
            $filteredData = $data->filter(function ($row) use ($indice) {
                return str_contains($row->indices, $indice->designation);
            });

            foreach ($filteredData as $row) {
                $result[] = [
                    'indice' => $indice->designation,
                    'alerts' => $row->alert_count,
                    'day' => $row->time_interval,
                ];
            }
        }

        return response()->json($result);
    }
    public function getDataByFilter(Request $request)
    {
        $query = DataCollection::withoutGlobalScopes()->whereDate('created_at', '>=', $request->start_date)
            ->whereDate('created_at', '<=', $request->end_date);

        if ($request->filled('device_id')) {
            $query->where('device_id', $request->device_id);
        }
        if ($request->filled('position_id')) {
            $query->where('position_id', $request->position_id);
        }
        if ($request->filled('espace_id')) {
            $positions = Position::withoutGlobalScopes()->where('espace_id', $request->espace_id)->pluck('id');
            $query->whereIn('position_id', $positions);
        }
        if ($request->filled('site_id')) {
            $espaces = Espace::withoutGlobalScopes()->where('site_id', $request->site_id)->pluck('id');
            $positions = Position::withoutGlobalScopes()->whereIn('espace_id', $espaces)->pluck('id');
            $query->whereIn('position_id', $positions);
        }
        $result = $query->selectRaw('DATE(created_at) as day, COUNT(*) as alerts')
            ->groupBy('day')
            ->orderBy('day', 'asc')
            ->get();

        return response()->json($result);
    }
    public function getFile($filename)
    {
        try {
            $tenant = TenantService::getTenant()->name;

            $path = "$tenant/$filename";
            $disk = Storage::disk('private');
            if (!$disk->exists($path)) {
                abort(404, "Fichier introuvable");
            }
            return Response::file(storage_path("app/private/$path"));
        } catch (\Throwable $th) {
            return response()->json([
                'message' => 'Une erreur est survenue lors de l\'accès au fichier.' . $th->getMessage(),
            ], 500);
        }
    }
}
