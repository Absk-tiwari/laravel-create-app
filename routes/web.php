<?php
use Illuminate\Support\Facades\{
    File,
    Route
};
use App\Http\Controllers\ConfigController;
use App\Http\Controllers\FileController;
use Illuminate\Http\Request;


Route::controller(ConfigController::class)->group(function(){
    Route::get('/',  'index' )->name('index');
    Route::get('create-project/{name?}','createProject')->name('createProject');
    Route::get('open-project/{name}','openProject')->name('openProject');
    Route::get('view-schema/{name}','viewSchema')->name('createMigrations');
    Route::get('convert','replaceFileName')->name('replaceFileName');
    Route::post('make-migrations/{name}','makeMigrations')->name('makeMigrations');
    Route::post('create-modules','createModules')->name('createModules');
    Route::post('navigate', 'navigate')->name('navigate');
    Route::post('delete','delete')->name('delete');
    Route::post('migrate', 'migrate')->name('migrate');
    Route::post('/upload-zip-template',  'storeZip')->name('upload.zip');
    Route::post('/find-and-convert',  'findAndConvertToBlade')->name('find.convert');

});

Route::controller(FileController::class)->group(function(){
    Route::post('read', 'read')->name('read-file');
    Route::post('write-file', 'write')->name('write-file');
});

Route::controller(App\Http\Controllers\DeveloperController::class)->group(function(){
    Route::get('index', 'index')->name('index');
    Route::get('get-developer', 'getDeveloper')->name('getDeveloper');
    Route::view('add-developer', 'addDeveloper')->name('addDeveloper');
    Route::get('edit-developer', 'editDeveloper')->name('editDeveloper');
    Route::post('create-developer', 'createDeveloper')->name('createDeveloper');
    Route::post('update-developer', 'updateDeveloper')->name('updateDeveloper');
});

Route::post('/overwrite-view-directory', fn(Request $req) => moveTo($req->from, $req->to));
Route::post('/extend-template', fn(Request $req) => serializeViews($req->views));


Route::controller(App\Http\Controllers\SettingController::class)->group(function(){
    Route::get('index', 'index')->name('index');
    Route::get('get-setting', 'getSetting')->name('getSetting');
    Route::view('add-setting', 'addSetting')->name('addSetting');
    Route::get('edit-setting', 'editSetting')->name('editSetting');
    Route::post('create-setting', 'createSetting')->name('createSetting');
    Route::post('update-setting', 'updateSetting')->name('updateSetting');
});
