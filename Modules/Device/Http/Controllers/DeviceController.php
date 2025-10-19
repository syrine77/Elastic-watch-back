<?php

namespace Modules\Device\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Modules\DataCollection\Entities\DataCollection;
use Modules\DataCollection\Http\Controllers\SystemErrorController;
use Modules\SubDevice\Entities\SubDevice;
use Modules\SubDevice\Entities\Scopes\SubDeviceScope;
use Modules\Device\Repositories\DeviceRepository;
use Modules\Device\API\DeviceResource;
use Modules\Device\Entities\Device;
use Modules\Device\Entities\KeepInLive;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\Device\Http\Requests\DeviceRequest;
use Modules\Device\Http\Requests\EditDeviceRequest;
use Modules\Device\Http\Requests\KeepInLiveRequest;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Http\Controllers\NotificationController;
use Modules\User\Entities\User;
use Modules\User\Entities\UserHasAccessToModel;
use Spatie\Permission\Middleware\PermissionMiddleware;

class DeviceController extends Controller
{

    /**
     * @var DeviceRepository
     */
    private $repo;

    public function __construct()
    {
        $this->repo = resolve(DeviceRepository::class);
        $this->middleware(PermissionMiddleware::class . ':view-device', ['only' => ['items', 'index', 'all', 'show', 'getSubDevices']]);
        $this->middleware(PermissionMiddleware::class . ':create-device', ['only' => ['store']]);
        $this->middleware(PermissionMiddleware::class . ':update-device', ['only' => ['update', 'switchStatus']]);
        $this->middleware(PermissionMiddleware::class . ':delete-device', ['only' => ['destroy']]);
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
            $index =  $this->repo->allQuery()
                ->with('device_etat')
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('mise_en_prod', 'like', '%' . $request->filter . '%')
                            ->orWhere('add_mac', 'like', '%' . $request->filter . '%');
                    }
                )
                ->with('device_serial')
                ->with('device')
                ->with('attachedToPosition')
                ->orderBy(
                    $sortBy,
                    $orderBy
                )
                ->get();
            return $index;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function getAllDevicesPaginated(Request $request)
    {
        try {
            Log::info("DeviceController@index called with request: ", $request->all());
            $perPage = $request->filled('perPage') ? $request->perPage : 10;
            $sortBy = 'created_at';
            $orderBy = 'desc';
            if ($request->input('sortBy')) {
                $sortBy = explode('-', $request->input('sortBy'))[0];
                $orderBy = explode('-', $request->input('sortBy'))[1];
            }
            $index =  $this->repo->allQuery()
                ->with('device_etat')
                ->when(
                    $request->has('filter'),
                    function ($query) use ($request) {
                        return $query->where('mise_en_prod', 'like', '%' . $request->filter . '%')
                            ->orWhere('add_mac', 'like', '%' . $request->filter . '%');
                    }
                )
                ->with('device_serial')
                ->with('device')
                ->with('attachedToPosition')
                ->orderBy(
                    $sortBy,
                    $orderBy
                )->paginate($perPage);
            Log::info("DeviceController@index returned: ", $index->toArray());

            return $index;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function getDevicesByType()
    {
        try {
            $devices = Device::with('isParentOf')
                ->with('isChildOf')
                ->where('etat_id', 4)

                ->get();

            return response()->json(['devices' => $devices], 200);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
    public function items()
    {
        return Device::all();
    }
    public function all(Request $request)
    {

        $request->merge(["perPage" => 0]);
        $index = $this->index($request);
        return $index;
    }
    public function switchStatus(Request $request)
    {
        try {

            $input = $request->validate([
                'device_id' => 'required'
            ]);
            $device = Device::findOrFail($input['device_id']);
            if ($device->etat_id == 1) {   // $statusOn
                $Device = $device->update([
                    'etat_id' => 2     // $statusOff
                ]);
                //dd("was 1: ",$device, $Device);
            } else {
                $Device = $device->update([
                    'etat_id' => 1        // $statusOn
                ]);
                //dd("was not 1: ",$device, $Device);
            }

            return $this->repo->passViewAfterUpdated($Device, 'Device');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function authenticateDevice(Request $request)
    {
        try {
            $input = $request->validate([
                'device_id' => 'required',
                'key' => 'required'
            ]);

            $device = Device::withoutGlobalScope(DeviceScope::class)->findOrFail($input['device_id']);

            if ($device->key == $input['key']) {
                $token = str_replace('\\', '', str_replace('/', '', Hash::make(rand(1000000, 9000000))));
                if ($device->etat_id != 1) {
                    $device->update([
                        'etat_id' => 4, // pending
                        'token' => $token
                    ]);
                } else {
                    $device->update([
                        'token' => $token
                    ]);
                }
                return response()->json(
                    [
                        "message" => "Authentication Success. Status=Pending",
                        "token" => $token,
                        "key" => $input['device_id'],
                        "device_serial_id" => $device->device_serial_id
                    ],
                    200
                );
            } else {
                Log::alert("Device authentication error" . $device->device_id);
                return response()->json(
                    [
                        "message" => "Authentication Failure. This incident will be reported",
                    ],
                    400
                );
            }
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function store(DeviceRequest $request)
    {
        $input = $request->validated();

        try {
            return DB::transaction(function () use ($input) {
                $today = now()->format('Ymd');

                // Lock the last inserted device for today
                $lastDevice = Device::withoutGlobalScope(DeviceScope::class)->where('id', 'like', $today . '%')
                    ->lockForUpdate()
                    ->orderBy('id', 'desc')
                    ->first();

                $lastIncrement = $lastDevice ? intval(substr($lastDevice->id, -6)) : 0;
                $nextIncrement = $lastIncrement + 1;
                $newId = $today . str_pad($nextIncrement, 6, '0', STR_PAD_LEFT);

                // Check again just in case (very rare but safe)
                if (Device::where('id', $newId)->exists()) {
                    throw new \Exception("Unexpected ID conflict. Please retry.");
                }

                $input['id'] = $newId;
                $input['created_by'] = auth()->id();

                // Set etat_id based on type
                $input['etat_id'] = match ($input['type']) {
                    'device' => 4,
                    'gateway' => 2,
                    default => null,
                };

                // Create device
                $device = $this->repo->create($input);

                // Give access to user
                if (auth()->check()) {
                    UserHasAccessToModel::create([
                        'user_id' => auth()->id(),
                        'accessible_id' => $device->id,
                        'accessible_type' => Device::class,
                    ]);
                }

                return $this->repo->passViewAfterCreated($device, 'Device');
            });
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }
    }
    public function addDeviceFromGateway(Request $request)
    {
        $validatedData = $request->validate([
            'device_id' => 'required',
            'token' => 'required|string',
            'designation' => 'required|string',
            'source' => 'nullable|string',
            'nature' => 'nullable|string',
            'alert_value' => 'nullable|numeric',
        ]);

        $gateway = Device::withoutGlobalScope(DeviceScope::class)->findOrFail($validatedData['device_id']);

        if ($gateway->token !== $validatedData['token']) {
            return response()->json('You are not authenticated', 400);
        }

        // Check for existing device under the same gateway and designation
        $existingDevice = Device::withoutGlobalScope(DeviceScope::class)
            ->where('parent_id', $validatedData['device_id'])
            ->where('designation', strtolower($validatedData['designation']))
            ->first();

        if ($existingDevice) {
            return $existingDevice->id;
        }

        try {
            return DB::transaction(function () use ($validatedData, $gateway) {
                $today = now()->format('Ymd');

                // Lock and fetch the last inserted device today
                $lastDevice = Device::withoutGlobalScope(DeviceScope::class)
                    ->where('id', 'like', $today . '%')
                    ->lockForUpdate()
                    ->orderBy('id', 'desc')
                    ->first();

                $lastIncrement = $lastDevice ? intval(substr($lastDevice->id, -6)) : 0;
                $nextIncrement = $lastIncrement + 1;
                $newId = $today . str_pad($nextIncrement, 6, '0', STR_PAD_LEFT);

                if (Device::where('id', $newId)->exists()) {
                    throw new \Exception("Unexpected ID conflict. Please retry.");
                }

                // Create device
                $device = Device::create([
                    'id' => $newId,
                    'parent_id' => $validatedData['device_id'],
                    'designation' => strtolower($validatedData['designation']),
                    'etat_id' => 4,
                    'device_serial_id' => $gateway->device_serial_id,
                    'type' => 'device',
                    'mise_en_prod' => now(),
                    'add_mac' => $gateway->add_mac,
                    'key' => $gateway->key,
                    'video' => $validatedData['source'],
                    'token' => $gateway->token,
                    'created_by' => $gateway->created_by,
                ]);

                // Give access to creator
                UserHasAccessToModel::create([
                    'user_id' => $device->created_by,
                    'accessible_id' => $newId,
                    'accessible_type' => Device::class,
                ]);

                return $newId;
            });
        } catch (\Exception $e) {
            Log::error('Device creation failed: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function edit(EditDeviceRequest $request)
    {
        Log::alert("in the edit api -----------------------------");
        Log::alert($request->all());

        $input = $request->validated();
        try {
            $input['updated_by'] = auth()->id();
            $Device = $this->repo->update($input, $input['id']);
            Log::alert($Device);
            return $this->repo->passViewAfterUpdated($Device, 'Device');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function show($id)
    {
        return new DeviceResource(
            $this->repo->find(
                $id
            )
        );
    }
    public function showDetails($device_id)
    {
        $device = Device::findOrFail($device_id);
        if ($device) {
            return response()->json($device, 200);
        } else {
            return response()->json(['message' => 'Device not found'], 404);
        }
    }
    public function getGateways()
    {
        $gateways = Device::withoutGlobalScope(Device::class)->where('type', "gateway")->get();

        return response()->json($gateways, 200);
    }
    public function update(DeviceRequest $request)
    {
        try {
            $input = $request->validated();
            $input['updated_by'] = auth()->id();
            $Device = $this->repo->update($input, $request['id']);
            return $this->repo->passViewAfterUpdated($Device, 'Device');
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
    public function destroy(int $id): JsonResponse
    {
        return $this->repo->passViewAfterDeleted($this->repo->delete($id), 'Device');
    }
    public function getDeviceLatestData(int $id)
    {
        try {

            $latest_data = DataCollection::where('device_id', $id)->latest()->first();

            return $latest_data;
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }
    public function getDeviceLatestDatas(int $id, int $limit = 5)
    {
        try {
            // Fetch the latest 5 data entries for the specified device ID
            $latest_data = DataCollection::where('device_id', $id)
                ->latest()
                ->limit($limit)
                ->get();

            return $latest_data;
        } catch (\Throwable $th) {
            // Handle any errors that may occur
            return $th->getMessage();
        }
    }
    public function getDeviceByID($device_id)
    {
        $device = Device::where('id', $device_id)->with('latest_data_collection')->with('sub_devices')->with('attachedToPosition')->first();
        return response()->json($device, 200);
    }
    public function storeKeepInLive(KeepInLiveRequest $request)
    {
        try {
            $device = Device::withoutGlobalScope(DeviceScope::class)->findOrFail($request->device_id);
            KeepInLive::create([
                'device_id' => $device->id,
                'status' => $request->status,
            ]);
            return response()->json(["message" => "Keep in live added successfully"], 200);
        } catch (\Throwable $th) {
            Log::error($th->getMessage());
            return response()->json(["message" => "Server error"], 500);
        }
    }
    public static function checkDeviceInLive($device_id)
    {
        try {
            Log::info("checkDeviceInLive", [$device_id]);

            // Load device without global scope
            $device = Device::withoutGlobalScope(DeviceScope::class)->findOrFail($device_id);
            $now = now();

            // Get latest KeepInLive status
            $last_keep_status = KeepInLive::where('device_id', $device_id)
                ->orderBy('created_at', 'desc')
                ->first();

            // Determine max duration from unit
            $unitMultipliers = ['S' => 1, 'M' => 60, 'H' => 3600];
            $multiplier = $unitMultipliers[$device->unite_timer] ?? null;

            if (!$multiplier) {
                throw new \Exception("Invalid time unit for device {$device_id}");
            }

            $max_duration = $device->timer * $device->frequence * $multiplier;

            // If no keep-alive record, mark offline, log error, and return
            if (!$last_keep_status) {
                $device->update(['in_live' => 0]);

                KeepInLive::create([
                    'device_id' => $device->id,
                    'status' => 0,
                ]);

                Log::info("No keep-alive found, setting device offline.");

                SystemErrorController::store($device_id, "Device {$device->name} has no keep in live status.");
                return true;
            }

            // Determine device state based on last ping
            $new_state = $now->diffInSeconds($last_keep_status->created_at) > $max_duration ? 0 : 1;

            if ($device->in_live !== $new_state) {
                // Update device live state
                $device->update(['in_live' => $new_state]);

                $alert_message = $new_state
                    ? "The equipment <{$device->designation}> is now online."
                    : "The equipment <{$device->designation}> is offline.";

                // Log new state
                KeepInLive::create([
                    'device_id' => $device->id,
                    'status' => $new_state,
                ]);

                $systemError = SystemErrorController::store($device_id, $alert_message);

                // Retrieve all users who have access to this device
                $userIds = UserHasAccessToModel::where("accessible_type", Device::class)
                    ->where("accessible_id", $device->id)
                    ->pluck('user_id');

                $users = User::whereIn('id', $userIds)->get();
                $title = $new_state ? 'Information Alert' : 'Critical Alert';

                foreach ($users as $user) {
                    $notif = Notification::create([
                        'title' => $title,
                        'body' => $alert_message,
                        'device_id' => $device->id,
                        'user_id' => $user->id,
                        'system_error_id' => $systemError->id
                    ]);
                    self::notifyUser($user, $title, $alert_message, $device->id, $notif->id);
                }
            }

            return true;
        } catch (\Throwable $th) {
            Log::error("Error in checkDeviceInLive: " . $th->getMessage());
            return false;
        }
    }
    /**
     * Send FCM notification to user if they have a token.
     */
    private static function notifyUser(User $user, string $title, string $message, int $deviceId, int $notificationId): void
    {
        if ($user->fcm_token) {
            NotificationController::sendNotification($user->fcm_token, $title, $message, $deviceId, $notificationId);
        }
    }
}
