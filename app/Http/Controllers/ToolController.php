<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Modules\DataCollection\Entities\DataCollection;
use Modules\Indice\Entities\Indice;

class ToolController extends Controller
{
    public function esp32(Request $request)
    {
        $params = $request->all();
        if(is_array($params)){
            foreach($params as $key => $value){
                $indice = Indice::where('designation',$key)->first();
                if($indice){
                    $data = new DataCollection();
                    $data->device_serial_number = 'xxxx';
                    $data->ip = '127.0.0.1';
                    $data->date_event = date('Y-m-d');
                    $data->indice_id = $indice->id;
                    $data->capteur_id = 1;
                    $data->position_id = 1;
                    
                    if($value < 0)
                        $data->valeur = 0;
                    else
                        $data->valeur = $value;

                    $data->save();


                }

            }

        }
        return 'done';


    }
}
