<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FileController extends Controller
{
    public function read(Request $request) {
        $content = file_get_contents($request->path);
        return [
            'status' => true,
            'content' => $content
        ];
    }

    public function write(Request $request) {
        try {
            $path = $request->input('path');
            $toWrite = $request->input('value');
            return [...$request->all()];
            //code...
        } catch (\Throwable $th) {
            //throw $th;
            logger("Exception writing file: {$th->getMessage()}");
        }
    }

}
