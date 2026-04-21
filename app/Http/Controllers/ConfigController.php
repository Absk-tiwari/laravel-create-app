<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process as FacadesProcess;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class ConfigController extends Controller
{
    private $root; // inside www directory
    private $base; // directory of opened project
    private $cDir; // controller directory of project being created
    private $migrationDir; // controller directory of project being created
    private $mDir; // model directory of project being created
    private $builder; // the project through which
    private $sampleBlade;
    private $sampleModel;
    private $sampleReact;
    private $migration;
    private $controller;
    private $routeGroup ;
    private $views = [ 'index' ]; // 'create', 'edit'
    private $methods = [
        'index'  => 'get',
        'get'    => 'get',
        'add'    => 'view',
        'edit'   => 'get',
        'create' => 'post',
        'update' => 'post',
    ];

    private $con = null;
    private $r = "Route::get('run-migrate/{migration}', [App\Http\Controllers\MigrationController::class,'run'])->name('migrate');";


    public function __construct() {

        $this->root = $_SERVER['DOCUMENT_ROOT'];
        $this->base = "{$this->root}/".(request()->project??collect(request()->segments())->last());
        $this->builder = base_path();
        $this->con = file_get_contents("{$this->builder}/samples/controller");

        $this->sampleBlade = file_get_contents("{$this->builder}/resources/views/sample/blade/index.blade.php");
        $this->sampleModel = file_get_contents("{$this->builder}/resources/views/sample/model.php");
        $this->migration   = file_get_contents("{$this->builder}/resources/views/sample/migration.php");
        $this->controller  = file_get_contents("{$this->builder}/resources/views/sample/controller.php");
        $this->sampleReact = file_get_contents("{$this->builder}/resources/views/sample/react.txt");
        $this->routeGroup  = file_get_contents("{$this->builder}/resources/views/sample/routes.php");


        // dd($this->base,request()->segments());

        $this->cDir = is_dir("{$this->base}/app/Http/Controllers/")? "{$this->base}/app/Http/Controllers/": $this->base;
        $this->mDir = is_dir("{$this->base}/app/Models/") ? "{$this->base}/app/Models/": $this->base;
        $this->migrationDir = is_dir("{$this->base}/database/migrations/") ? "{$this->base}/database/migrations/": $this->base;

    }

    public function createProject($name) {
        set_time_limit(600);
        $command = "composer create-project laravel/laravel $this->root/$name --prefer-dist";
        $keyCmd = "cd $this->root/$name && php artisan key:generate";
        $output = shell_exec($command);

        $keyOutput = shell_exec($keyCmd);
        return [
            'status'=> boolval($output),
            "message" => "depend karta hai status par. <-^",
            'key-status' => boolval($keyOutput)
        ];

    }

    public function openProject(){

        $files = array_merge(File::directories($this->base), File::files($this->base));
        $modules = array_map(fn($c)=>basename($c), File::files($this->cDir));
        $code = [];
        foreach($modules as $file){
            $code[$file] = file_get_contents("$this->cDir/$file");
        }
        return view('open-project', [
            'root' => $this->base,
            'dbDetails'=> getDbDetails($this->base),
            'files' => $files,
            'modules' => $modules,
            'code' => $code,
        ]);

    }

    public function index(){
        $projects = array_filter(File::directories($this->root),function($p){
            if(file_exists("$p/artisan")) { // only laravel projects will be listed
                return basename($p);
            }
        });
        return view('home',
        [
            'projects' => array_map(fn($p)=> basename($p), $projects)
        ]);
    }

    public function viewSchema($project){


        $modules = [];//array_map(fn($f)=>basename($f), File::files("{$this->base}/app/Models"));
        $keys = [];
        $cols=[];
        $migrations=[];
        $migrations = scandir("{$this->base}/database/migrations");
        $dbName = getDbDetails($this->base , true);
        Config::set('database.connections.dynamo.database', $dbName);

        $tables = [];
        $exists = DB::select(
            "SELECT SCHEMA_NAME
            FROM INFORMATION_SCHEMA.SCHEMATA
            WHERE SCHEMA_NAME = ?",
            [$dbName]
        );

        if(empty($exists)){
            logger("Database $dbName does not exist");
        }
        if($exists) {
            foreach(DB::connection('dynamo')->select('SHOW TABLES') as $table) {

                $key = "Tables_in_".strtolower($project);
                // dd($key, $table);
                $table = $table->{$key};
                $tables[$table]= DB::connection('dynamo')->select("SHOW COLUMNS from $table");
            }
        }
        DB::reconnect('mysql');  // reconnect

        foreach ($migrations as $file) {

            if($file === '.' || $file === '..') continue;
            $name = explode("create_", $file);

            $name = count($name)>1 ? $name[1]: $name[0];
            $name = str_replace(".php","",$name);
            $cols[$file] = extractColumns(file_get_contents($this->migrationDir."/".$file));
            $modules[] = $file;
            $keys[basename($file)] = str_replace("_table","",$name);

        }
        // dd([
        //     'modules' => $modules,
        //     'columns' => $cols,
        //     'migrations' => $migrations,
        //     'root' => $this->base,
        //     'tables' => $tables,
        //     'keys' => $keys
        // ]);

        return view('view-schema', [
            'modules' => $modules,
            'columns' => $cols,
            'migrations' => $migrations,
            'root' => $this->base,
            'tables' => $tables,
            'keys' => $keys
        ]);

    }
    public function makeMigrations(Request $req, $project)
    {
        // dd($req->all(),$this->base);
        $cols = [];

        if($req->id != 'false') {
            $cols[] = '$table->id();';
        }
        $tabs = str_repeat(' ', 11);
        foreach(json_decode($req->columns) as $key => $col)
        {
            $default=null;
            if($col->default) {
                if (!preg_match("/^[a-zA-Z\s]+$/u", $col->default)) {
                    $default = json_decode($col->default);
                }
            }
            $line = "\$table->{$col->type}('{$col->field}')". ($col->null? "->nullable()": null). ($col->default? "->default($default)":""). ";";
            $cols[] = $key == 0 && !$req->id? $line : "$tabs $line"; // for indentation
        }

        if($req->timestamps != 'false') {
            $cols[]= "$tabs \$table->timestamps();";
        }

        $cols = implode("\n", $cols);
        // dd($cols);
        $migration = str_replace("//", $cols, $this->migration);
        // dd($migration);
        $migration = str_replace("{table}", $req->module, $migration); // dont forget tables are plural

        $fileName = !$req->fileName ? date('Y_m_d_His')."_create_{$req->module}_table.php": $req->fileName;
        // dd($fileName, "{$this->root}/$project/database/migrations/$fileName");

        $opened = fopen("{$this->root}/$project/database/migrations/$fileName", 'w');
        if($opened) {
            fwrite($opened, $migration); // migration file ready to go
            fclose($opened);
        }

        //  MAKE A CONTROLLER IN DESTINATION PROJECT TO HANDLE THE LATEST MIGRATION
        // if(!file_exists("{$this->cDir}/MigrationController.php"))
        // {
        //     $targetC = fopen("{$this->cDir}/MigrationController.php", 'w');
        //     if($targetC) {
        //         fwrite($targetC, $this->con);
        //         fclose($targetC);
        //     }

        //     $webp = fopen("{$this->base}/routes/web.php", "a+");
        //     if($webp) {
        //         fwrite($webp, $this->r);
        //         fclose($webp);
        //     }
        // }
        // route added, controller ready & migration is already created, now just go to path & run migration

        // if($output)
        // {
            if($req->view != 'false') {
                $this->createViews($req->module, $req->columns);
            }

            $req->merge([
                'migration' => $fileName ,
                'project' => $project
            ]);

            return $this->migrate($req);

            return ['status' => true, "message" => "Migration & views created", 'path' => "http://localhost/{$req->project}/public/migrate/{$fileName}"];
        // } else {
        //     return ['status' => false, "message" => "Error in running migration", 'output' => $output ];
        // }
    }

    public function migrate(Request $req) {
        try {
            $path = $req->migration;
            $projectPath = "{$this->root}/{$req->project}";
            // dd($projectPath);

            $migrationFile = "database/migrations/$path";

            $result = FacadesProcess::run("php $projectPath/artisan migrate --path=$migrationFile --force");

            return [
                "status" => true,
                "result" => $result->output(),
                "message"=> $result->output()."Migrations completed successfully!"
            ];

        } catch (\Throwable $th) {
            //throw $th;
            return ['status' => false, 'message' => $th->getMessage()];
        }

    }

    public function createModules(Request $req){

        if(!$req->modules) return ["status"=> false,"message"=> "empty input"];
        // dd($req->all());
        foreach($req->modules as $module)
        {
            $className = substr($module, -1) == 's' ? ucfirst(substr($module, 0, -1)) :ucfirst($module);
            $this->createMigration($className);
            $this->createModel($className);
            $this->addRoutes($className);
            $this->createController($className);
        }
        return ['status' => true, 'message' => 'Controllers & Models created!'];

    }

    public function createMigration($class)
    {
        $class = strtolower($class);
        $fileName = date('Y_m_d_His').random_int(100000, 999999)."_create_{$class}s_table.php";

        $migration = str_replace("{table}", $class."s", $this->migration); // dont forget tables are plural
        $opened = fopen("{$this->base}/database/migrations/$fileName", 'w');

        if($opened) {
            fwrite($opened, $migration); // migration file ready to go
            fclose($opened);
        }
        logger("Done creating migration $fileName");

    }

    public function createController($class)
    {
        $className = ucfirst($class)."Controller";
        $open = fopen("{$this->cDir}"."$className.php","w");
        if($open) {
            $controller = str_replace('{name}', $className, $this->controller );
            $controller = str_replace('{model}', ucfirst($class), $controller );
            fwrite($open, $controller);
            fclose($open);
        }
        logger("Done creating controller $className");

    }

    public function createModel($class){

        // dd("{$this->mDir}$class.php", $this->sampleModel);
        $open = fopen("{$this->mDir}"."{$class}.php", "w");
        if($open){
            $model = str_replace('{name}', $class, $this->sampleModel);
            $model = str_replace('//', 'protected $guarded=[];', $model );
            fwrite($open, $model);
            fclose($open);
        } else {
            logger('couldn\'t create model file');
        }
        logger("Created model $class.php");

    }

    public function addRoutes($class)
    {
        $cName = "{$class}Controller";
        $lowerName = strtolower($class);
        $opened = fopen("{$this->base}/routes/web.php",'a+');
        if($opened){
            $routes = str_replace('{controller}', $cName, $this->routeGroup);
            $urls = [];
            foreach($this->methods as $prefix => $type)
            {
                if($prefix == 'index')
                {
                    $urls[] = "Route::$type('$prefix', '$prefix')->name('$prefix');";
                    continue;
                }
                $urls[] = str_repeat(' ',4)."Route::$type('$prefix-$lowerName', '{$prefix}{$class}')->name('{$prefix}{$class}');";
            }
            $routes = str_replace("//", implode("\n", $urls) , $routes);
            // dd($urls, $routes);
            fwrite($opened,$routes);
            fclose($opened);
        }
        logger("Routes created\n");
    }

    public function createViews($module='', $columns=[])
    {
        foreach($this->views as $view)
        {
            $dir = "{$this->base}/resources/views/$module";
            if(!is_dir($dir)){
                mkdir($dir,0777, true);
            }
            $view = "$dir/$view.blade.php";
            $opened = fopen($view, "w");

            if($opened)
            {
                $content = str_replace('{name}', $module, $this->sampleBlade);
                $cols=[];
                $heads=[];
                $i=0;
                foreach($columns as $col)
                {
                    $cLine = '<td> $'.$module."->".$col.' </td>';
                    $hLine = '<th> '.ucfirst($col).' </th>';
                    $cols[] = $i==0 ? $cLine: str_repeat(" ", 36).$cLine;
                    $heads[] = $i==0 ? $hLine: str_repeat(" ", 40).$hLine;
                    $i++;
                }
                $cols = implode("\n", $cols);
                $heads = implode("\n", $heads);
                $content = str_replace('{heads}', $heads, $content);
                $content = str_replace('{cols}', $cols, $content);

                fwrite($opened, $content);
                fclose($opened);
            }
        }

    }

    public function replaceFileName(Request $req)
    {
        $rDir = null;
        $rDir = $req->path ? "$req->path/resources/views" : "{$this->root}/$req->folder/resources/views";
        // $files = array_map(fn($n) => basename($n), File::allFiles($rDir));
        $tgetExtension = $req->to ?? '.blade.php';
        $template = $this->sampleReact;
        $files = File::allFiles($rDir);
        // dd($files);
        foreach($files as $file) {
            $path = $rDir."/".basename($file);
            try {
                // $oldContent = file_get_contents($file);
                // $oldContent = str_replace("@section('content')","", $oldContent);

                // $content = str_replace("@endsection","", $oldContent);
                $name = explode('.',basename($file))[0];
                $maybeDashed = "$name$tgetExtension";
                // dd($maybeDashed);
                rename($path, "$rDir/$maybeDashed");
                // $newName = str_contains($maybeDashed,'-')? explode("-", $maybeDashed): $maybeDashed;
                // $newName = is_array($newName) ? $newName[0].ucfirst($newName[1]) : $newName;
                // $template = str_replace("{name}", $newName, $template );
                // $template = str_replace("{content}", $oldContent, $template);

                // $cleanedText = preg_replace('/<!--.*?-->/', '', $oldContent);
                // break it from header closing point that will represent actual content of each page
                // $withFooter = explode('</header>', $cleanedText)[1];
                // $actual = explode('<footer class="footer-dark" style="background-image: url(images/f-bg.jpg);">', $withFooter)[0];

                // $actual = explode('</body>', $actual)[0];
                // $s = ['{name}','{content}'];
                // $r = [str_replace(".jsx","",$newName), $actual];

                // $newText = str_replace($s, $r, $template);
                // // dd(vars: $newText);
                // $opened = fopen($file,"w");
                // if($opened){
                //     fwrite($opened, $newText);
                //     fclose($opened);
                // }


            } catch (\Throwable $th) {}

        }
        // dd('ruk');
        return ['status'=> true, 'message'=> "Converted successfully!"];
    }

    public function navigate(Request $req) {
        try {
            $title = str_replace( "$this->root/", '', $req->path);

            $folders = File::directories($req->path);
            $files = File::files($req->path);
            return view('navigate', compact('files','folders', 'title'));

        } catch (\Throwable $th) {
            dd($th->getMessage());
        }
    }

    function getAllContents($folder)
    {
        return array_diff(scandir($folder), array('.', '..'));
    }

    public function delete(Request $request) {
        try {

            if($request->type === 'folder') {
                $resp = deleteFolder($request->path);
            } else {
                if(File::exists($request->path)) {
                    File::delete($request->path);
                } else {
                    return ['status' => false, 'message' => "File doesn't exist!"];
                }
                $resp=true;
            }
            if($resp===false) throw new \Exception("Path not defined!");
            return [
                'status' => true,
                'resp' => $resp,
                "message" => $request->type=='folder' ? "Folder deleted!": "File deleted!"
            ];

        } catch (\Throwable $th) {
            return ['status' => false, 'message' => $th->getMessage()];
        }
    }

    public function storeZip(Request $request) {
        try {

            $request->validate([
                'file' => 'required|file|mimes:zip|max:20480', // max 20MB
            ]);

            // ✅ Store temporarily (in storage/app/tmp)
            $zipPath = $request->file('file')->store('tmp');

            $fullZipPath = storage_path('app/private/' . $zipPath);

            // ✅ Create folder for extraction
            $extractPath = storage_path('app/tmp/unzipped_' . time());
            mkdir($extractPath, 0777, true);

            // ✅ Extract using ZipArchive
            $zip = new ZipArchive;
            if ($zip->open($fullZipPath) === true) {
                $zip->extractTo($extractPath);
                $zip->close();
            } else {
                return response()->json([
                    'error' => 'Failed to open ZIP file.'
                ], 403);
            }
            // ✅ Optional: Delete the ZIP after extracting
            Storage::delete($zipPath);

            return response()->json([
                'message' => 'ZIP stored successfully!',
                'extracted_to' => $extractPath,
                'files' => scandir($extractPath),
                'status' => true,
                'zipPath' => $fullZipPath,
                'project' => $request->project
            ]);

        } catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'status' => false,
                'exception' => $th->getMessage(),
                'message' => "Something went wrong!"
            ]);
        }
    }

    public function findAndConvertToBlade(Request $request){
        try {
            $folders = findHtmlDirectories($request->path);
            // logger("Itne folders mile hain jisme html hona chahiye :- \n\n".json_encode($folders));

            if(count($folders)) {
                // check if a project exists already with that name
                $project = "{$this->root}/$request->project";
                if(!File::isDirectory($project)) {

                    $created = (object) $this->createProject($request->project);
                    if($created->status) {
                        // now files must be moved from the extracted position to the created-project position
                        $this->replaceFileName($request);
                    }

                } else {

                    return [
                        'status' => false,
                        'notice' => "Project already exists!",
                        'message' => "Project already exists! Going ahead may overwrite the file contents!",
                        'from' => $folders[0],
                        'to' => "{$project}/resources/views"
                    ];

                }

            }

            return response()->json([
                'status' => true,
                'folders' => $folders
            ]);

        } catch (\Throwable $th) {
            //throw $th;
            return [
                'status' => false,
                'exception' => $th->getMessage(),
                'message' => "An exception occurred, Something went wrong!"
            ];

        }
    }

}
