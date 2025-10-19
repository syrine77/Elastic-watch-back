<?php

namespace Modules\DataCollection\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Routing\Controller;
use Modules\DataCollection\Http\Requests\AlertRequest;

class AlertController extends Controller
{

    public function index()
    {
        
    }


    /**
     * Store a newly created resource in storage.
     * @param AlertRequest $request
     * @return Renderable
     */
    public function store(AlertRequest $request)
    {
        //
    }


    /**
     * Update the specified resource in storage.
     * @param AlertRequest $request
     * @param int $id
     * @return Renderable
     */
    public function update(AlertRequest $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }
}
