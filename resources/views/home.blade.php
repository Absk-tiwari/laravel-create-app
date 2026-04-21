@extends('layouts.default')

@section('content')
    <style>
        .project-card:hover{
            box-shadow: 20px 20px 50px 0px #ececec inset;
        }
        .project-card{
            display:flex;
            justify-content:center;
            /* min-height:50px; */
            margin:5px;
            gap:5px;
            flex-direction: row;
            a {
                border-right: 1px solid;
                text-decoration:none;
                color:black;
                padding-right:10px;
            }
            .btn{
                border: none!important;
            }
        }
        .del-pr{
            padding:5px 1px;
            /* color:#bf7d7d; */
        }
    </style>
    @include('layouts.header')
    <div class="content-wrapper">
        <div class="row">
            <div class="col-md-6 grid-margin strech-card">
                <h5>Name of project</h5>
                <div class="d-flex w-100">
                    <div class="col-6">
                        <input type="text" name="name" class="form-control" placeholder="Project name" style="border-top-left-radius:50px;border-bottom-left-radius:50px;border:1px solid">
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn btn-success " onclick="create()" style="border-top-right-radius:50px;border-bottom-right-radius:50px;">
                            Create Laravel Project
                        </button>
                    </div>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary mt-2 btn-rounded" onclick="repModal()">Change extension</button>
                    <br>
                    <button type="button" class="btn btn-secondary mt-2 btn-rounded" onclick="organise()"> Organise views layout </button>
                    <br>
                    <button type="button" class="btn btn-secondary mt-2 btn-rounded" onclick="assetLink()"> Link with asset path </button>
                    <label for="bannerImg" class="form-label position-relative labelImg" style="cursor:pointer;">
                        <div style="background:lightgray;border-radius:30px;padding:10px;" >
                            Upload Template
                        </div>
                    </label>
                    <input type="file" name="template" onchange="uploadTemplate(this)" data-name="template" id="bannerImg" class="d-none" accept=".zip">
                </div>

            </div>
            <div class="col-md-6">
                <div class="card mt-3 " style="border:1px solid">
                    <div class="card-header bg-info text-white text-center">
                        <h3>Available Projects</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach ($projects as $project)
                                @if(!in_array($project,['wamplangues','wampthemes']))
                                    <div class="card mt-1 bg-light text-dark project-card" data-project="{{$project}}">
                                        <a href="{{ url('open-project/'.$project)}}">  {{ $project }}
                                        </a>
                                        <iconify-icon class="btn btn-sm fs-4 del-pr" data-name="{{$project}}" icon="mdi:close"></iconify-icon>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    <button data-target=".repModal" data-toggle="modal" class="d-none convert" type="button"></button>
    <button data-target=".orgModal" data-toggle="modal" class="d-none organ" type="button"></button>
    <div class="modal repModal">
        <div class="modal-dialog">
            <div class="modal-content modal-md">
                <form id="convert">
                    <div class="modal-header">
                        <div class="modal-title">
                            <h4>Convert file extension</h4>
                        </div>
                    </div>
                    <div class="modal-body">
                        <h5>Choose one</h5>
                        @foreach ($projects as $p)
                            @if(!in_array($p, ['wamplangues','wampthemes']))
                                <button type="button" class="btn-success btn btn-sm mt-2 mb-2 ms-2" onclick="startConversion(this)" data-project="{{$p}}">{{$p}}</button>
                            @endif
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <div class="btn btn-gray btn-rounded close" style="border:1px solid" type="button" data-dismiss="modal" >Close</div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal orgModal">
        <div class="modal-dialog">
            <div class="modal-content modal-md">
                <form id="organise">
                    <div class="modal-header">
                        <div class="modal-title">
                            <h4>Organise layouts</h4>
                        </div>
                    </div>
                    <div class="modal-body">
                        <h5> Below projects don't have layouts </h5>
                        @foreach ($projects as $p)
                            @if(!file_exists($_SERVER['DOCUMENT_ROOT']."/$p/resources/views/layouts"))
                                @if(!in_array($p, ['wamplangues','wampthemes']))
                                <button type="button" class="btn-success btn btn-sm mt-2 mb-2 ms-2" data-project="{{$p}}">{{$p}}</button>
                                @endif
                            @endif
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <div class="btn btn-gray btn-rounded close" style="border:1px solid" type="button" data-dismiss="modal" >Close</div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal assetModal">
        <div class="modal-dialog">
            <div class="modal-content modal-md">
                <form id="organise">
                    <div class="modal-header">
                        <div class="modal-title">
                            <h4>Organise layouts</h4>
                        </div>
                    </div>
                    <div class="modal-body">
                        <h5> Below projects don't have layouts </h5>
                        @foreach ($projects as $p)
                            @if(!file_exists($_SERVER['DOCUMENT_ROOT']."/$p/resources/views/layouts"))
                                @if(!in_array($p, ['wamplangues','wampthemes']))
                                <button type="button" class="btn-success btn btn-sm mt-2 mb-2 ms-2" data-project="{{$p}}">{{$p}}</button>
                                @endif
                            @endif
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <div class="btn btn-gray btn-rounded close" style="border:1px solid" type="button" data-dismiss="modal" >Close</div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <button class="d-none assetBtn" data-target=".assetModal" data-toggle="modal" type="button" ></button>
    <script>

        let convertTo = null;
        let viewPath = null;
        function create() {
            let route= "{{route('createProject',['name'=>'test'])}}";
            route = route.replace('test', document.querySelector('input[type="text"]').value)
            let a =document.createElement('a')
            a.href= route;
            a.click()
        }

        function repModal(){
            $('.convert').click()
        }

        function organise(){
            $('.organ').click()
        }

        function startConversion(btn, project=null){
            let convertTo=null,folder=null;
            if(project===null) {
                convertTo = prompt("Enter extension");
                if(!convertTo) return error("Operation cancelled");
                folder = btn.dataset.project
            } else {
                convertTo= '.blade.php',
                folder = project;
            }

            $.ajax({
                url:'{{ route("replaceFileName") }}',
                data:{folder, to: convertTo},
                success:res => {
                    if(res.status){
                        success(res.message);
                        viewPath = ROOT + '/' + project + '/resources/views';
                        extendBlade(viewPath);
                    }
                }
            })
        }

        function assetLink() {
            $('.assetBtn').click()
        }

        function uploadTemplate(elem) {

            const projectName = prompt("Enter the project name: ");
            if(!projectName) {
                return alert("Operation cancelled!");
            }
            const fd= new FormData();
            fd.append('file', elem.files[0]);
            fd.append('_token', _token);
            fd.append('project', projectName);

            $.ajax({
                url: "{{ route('upload.zip') }}",
                type:'POST',
                contentType:false,
                processData: false,
                data : fd,
                success: res => {
                    if(res.status) {
                        forwardToConverion(res.extracted_to, res.project)
                    }
                },
                error : err => {
                    console.log(err)
                }
            })
        }

        function forwardToConverion(path, project){

            $.ajax({
                url: "{{ url('/find-and-convert') }}",
                type:"POST",
                data : { _token , path, folder:path, project },
                success: res => {
                    if(!res.status){
                        warning(res.notice)
                        if(confirm(res.message)){
                            moveFilesToProject(res.from,res.to)
                        }
                    }
                }
            })

        }

        async function moveFilesToProject(from,to){
            // to me /resources/views added hai
            let project = to.replace(ROOT + '/', '');
            project = project.replace('/resources/views', '')
            toServer({
                url:"{{ url('/overwrite-view-directory') }}",
                data: {from,to,project},
                success: res => {
                    if(res.status) {
                        toast("Converting moved files to blade views...");
                        startConversion('.blade.php', project)
                    }
                }
            })
        }

        function extendBlade(views) {
            toServer({
                url: "{{ url('extend-template') }}",
                data: {views}
            });
        }

        $('.del-pr').click(function(){
            if(!confirm("Are you sure?")) return toast("operation cancelled");
            const {name} = this.dataset;
            const currentEl = this;
            var icon = $(this).parent().find('iconify-icon');
            $(currentEl).parent().parent().addClass('removing');
            icon.attr('icon','eos-icons:loading');
            $(currentEl).parent().addClass('removal');
            // return console.log();
            toServer({
                url:routes.delete,
                data: {type:"folder", path: `${ROOT}/${name}`},
                done: () => {
                    icon.attr('icon', 'mdi:close')
                    $(currentEl).parent().parent().removeClass('removing');
                    $(currentEl).parent().remove();
                }
            });
        })

    </script>

@endsection
