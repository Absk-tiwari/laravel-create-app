<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> {{ $title??'' }} | Development </title>

    <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
    <link href="{{ asset('css/select2.min.css') }}?fdg" rel="stylesheet" />

    <script src="{{ asset('js/popper.min.js')}}"></script>
    <script src="{{ asset('js/bootstrap.min.js')}}"></script>

    <script src="{{ asset('js/select2.min.js')}}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?svf">
    <link rel="stylesheet" href="{{ asset('css/contextmenu.css') }}">
    <script src="{{ asset('js/common.js') }}?fs"></script>
    <script src="{{ asset('js/htmlbuddy.js') }}"></script>
    <script src="{{ asset('js/contextmenu.js') }}"></script>
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <!-- toaster -->
    <script>
        const _token = "{{ csrf_token() }}";
        const baseURL = "{{ url('/') }}";
        let LAST_STATUS = false;
        const ROOT = "{{ $_SERVER['DOCUMENT_ROOT'] }}";
        let projectName = "{{ $projectName??'' }}";
    </script>
    <style>
        input[readonly] {
            border: none!important;
            height: 1rem;
        }.ql-toolbar{display:none}
        input.readonly:not([readonly]) {
            border: none;
            /* padding: 16px !important; */
            border-radius: 20px;
            background-color: #e3e4e6;
            margin: 1px;
            height:1rem;
        }
        .shadowed {
            box-shadow: 0 1.4rem 1.4rem rgba(0, 0, 0, 0.475);
        }
        .btn {
            border: 1px solid gray
        }
        .eight-spaces {
            padding-left: 60px;
        }
        .twelve-spaces {
            padding-left: 80px;
        }
        .sixteen-spaces {
            padding-left: 100px;
        }
        .four-spaces {
            padding-left: 30px;
        }
        .one-spaces {
            padding-left: 7px;
        }
        .code-view b {
            font-weight: 500;
        }
        .migration-modal{width:900px!important;left:-190px!important}
        div.first {
            width: 15%;
            justify-content: center;
            place-items: center;
            align-items: center;
            align-self: center;
            height: 100%;
            cursor: pointer;
        }
    </style>
    <script>
        async function ajax(url, data, type = 'GET') {
            $.ajax({
                url: baseURL + url,
                type,
                data,
                success: res => {
                    console.log(res)
                    LAST_STATUS = res.status
                    if (res.status) {
                        success(res.message)
                    } else {
                        error(res.message)
                    }
                }
            });
        }
    </script>
    @vite(['resources/js/react.jsx'])
</head>

<body>

    <div class="container-scroller">
        @yield('content')
    </div>
    <button class="d-none c-view" data-target=".code" data-toggle="modal"></button>
    <div class="modal code">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="filename"></h5>
                </div>
                <div class="modal-body code-view">
                    <div class="contains" id="code-editor">
                        <p></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-primary edit-code"> Edit </button>
                    <button type="button" class="btn btn-sm btn-light close" data-dismiss="modal"> Close</button>
                </div>
            </div>
        </div>
    </div>
    <iframe style="width: 100%; height: 1px; visibility: hidden" src="about:blank" name="_print"></iframe>

    @if(session('success'))
    <div id="toast-message" data-message="{{ session('success') }}" data-type="success"></div>
    @endif
    @if(session('error'))
    <div id="toast-message" data-message="{{ session('error') }}" data-type="error"></div>
    @endif

    <div id="toast-root"></div>
    <script>

        let previousInput;
        var quill = new Quill('#code-editor', {
            theme: 'snow'
        });
        let identifier;

        const routes = {
            migrate: "{{ route('migrate') }}",
            delete: "{{ route('delete') }}"
        }


        const copy = async path => {
            if(!path) return warning("No path data-set defined");
            navigator.clipboard.writeText(path).then(() => alert("Path copied..."))
        }

        document.addEventListener("keydown", function(e) {
            if (e.key === 'Escape') {
                $('.close').click()
            }
        });

        $(function() {

            $('.select2').each(function(i, el) {
                const placeholder = el.dataset.placeholder || 'Select options';
                $(el).select2({
                    tags: true,
                    placeholder
                })
            })

            $('aside > *').on('contextmenu', function(e) {
                const {
                    path,
                    name
                } = this.dataset;
                identifier = name;
                let options = [
                    new ContextMenuItem('fa fa-trash-o', 'Delete', Delete.bind(null, path)),
                    new ContextMenuItem('fa fa-link-o', 'Copy Path', copy.bind(null, path)),
                ];
                e.preventDefault();
                new ContextMenu(this, options, () => this.classList.add('force-hover'))
            })

            $('aside tr:not(.folder)').click(function() {
                viewCode(this)
            })

            function Delete(path) {
                if (confirm("Are you sure?")) {
                    toServer({
                        url: "{{ route('delete') }}",
                        data: {
                            type: path.indexOf('.') === -1 ? 'folder' : 'file',
                            path,
                        },
                        success: res => {
                            $(`tr[data-name="${identifier}"]`).remove();
                        }
                    })
                }
            }
        });

        let number = ['', 'one', '', '', 'four', '', '', '', 'eight', '', '', '', 'twelve', '', '', '', 'sixteen'];
        const CODE = <?php echo isset($code) ? json_encode($code) : json_encode(new stdClass); ?>;

        function viewCode(el) {

            $('button.c-view').click()
            $('.filename').html(el.dataset.name)
            if (el.dataset.media) {
                // return showMedia(file)
                document.querySelector('.code-view .contains').innerHTML = "<p>Not ready for media files yet!</p>";
            } else {
                if(el.dataset.path) {

                    return toServer({
                        url:"{{ route('read-file') }}",
                        data: {...el.dataset, _token},
                        success: function(res){
                            console.log(res);
                            quill.root.innerText = res.content;
                        }
                    })
                }
                let code = CODE[el.dataset.name]
                code = code.replace('"', '\'')
                code = code.split("\n")
                if (code.length == 1) {
                    let ups = CODE[el.dataset.name];
                    code = ups.split("\\n")
                }
                let plate = document.querySelector('.code-view .contains')
                plate.innerHTML = '';

                code.forEach(line => {
                    line = line.replace(/\\\//g, "/")
                    line = (line.replace(/\\{2}/g, "/")).replace(/\\/g, '')
                    className = line.split(' ').filter(i => i == '').length
                    let div = new HtmlBuddy('div')
                    div.a('b').p('className', className ? `${number[className]}-spaces` : '').t(line)
                    div.a('br')
                    plate.appendChild(div.elem)
                })
            }
        }

        function showMedia(elem) {
            const a = document.createElement('a')
            a.href = elem.dataset.path
            a.target = '_blank';
            a.click()
        }

        $('.code-view .contains').on('keydown', function() {
            if (event.ctrlKey && event.key === 's') { // save code
                event.preventDefault();
                $('.save-code').click()
            }
            if (event.ctrlKey && event.altKey && event.shiftKey && event.key === 'ArrowDown') {
                let selection = document.getSelection();
                if (selection.rangeCount > 0) {
                    let range = selection.getRangeAt(0);
                    let node = range.startContainer;
                    while (node && node.nodeType !== 1) {
                        node = node.parentNode.parentNode
                    }
                    let cloned = node.cloneNode(true)
                    node.after(cloned)
                }
            }
        })

        $('.edit-code').click(function() {
            const plate = document.querySelector('.modal-body.code-view .contains')
            if (this.classList.contains('save-code')) {
                plate.contentEditable = false;
                this.innerText = 'Edit'
                this.className = 'btn btn-primary btn-sm btn-rounded edit-code'
            } else {
                plate.contentEditable = true;
                this.innerText = 'Save'
                this.className = 'btn btn-success btn-sm btn-rounded save-code'
            }
        });

        $('button.migration').click(function() {

            if(!confirm("Are you sure?")) return window.warning("Operation cancelled...");
            const current = this;
            const {
                migration,
                actionType,
            } = current.dataset;

            const payload = current.dataset.path ? current.dataset : {};

            current.querySelector('.text').style.display = 'none';
            current.querySelector('#btnSpinner').style.display = 'inline-block';
            const project = "{{ $root??'' }}";

            toServer({
                url: routes[actionType],
                data: {
                    migration,
                    root: project,
                    ...payload
                },
                success: res => {
                    if (res.status) {
                        success(res.message)
                        if (actionType == 'delete') {
                            setTimeout(() => {
                                $('tr#' + payload.index).remove();
                            }, 1500);
                        }
                        return;
                    }
                    toast(res.result ? res.result.replaceAll("\n", "") : res.message);
                },
                done: () => {
                    current.querySelector('.text').style.display = 'inline-block';
                    current.querySelector('#btnSpinner').style.display = 'none';
                }

            })
        });


        window.addEventListener('DOMContentLoaded', function(){
            const lists = document.querySelectorAll('li.editable');
            [...lists].forEach( li => {
                const input = li.querySelector('input');
                const button = li.lastElementChild;
                let dataset = null;
                li.addEventListener('dblclick', function(e){
                    dataset = this.dataset;
                    input.removeAttribute('readonly');
                    previousInput=input.value;
                    $(button).show()
                    console.log(input,dataset);
                });
                button.addEventListener('click', function(e){
                    input.setAttribute('readonly',true);
                    toServer({
                        url:"{{ route('write-file') }}",
                        data: {
                            _token,
                            path: `${baseURL}/${dataset.editFile}`,
                            key: dataset.key ,
                            value: input.value ,
                            lookFor: previousInput,
                            project: projectName
                        },
                        done: ()=> {
                            $(button).hide();
                            previousInput=null;
                        }
                    })
                });
            })
        });

    </script>
</body>

</html>
