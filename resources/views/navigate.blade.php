@extends('layouts.default')
@section('content')
<?php
    if(!isset($code)) {
        $code = [];
    }
?>
@include('layouts.header')
<div class="d-flex">
    <aside class="aside" style="max-height:90vh;place-content:center;overflow-y:scroll">
        <table>
            @foreach ($folders as $fol)
                <tr data-path="{{ $fol }}" class="folder"><td style="border: 1px solid;padding:10px">{{basename($fol)}}</td></tr>
            @endforeach
            @foreach ($files as $f)
            <?php
                if(isCode(basename($f))) {
                    $code[basename($f)] = json_encode(file_get_contents($f));
                }
            ?>
                <tr
                    data-path="{{ $f }}"
                    data-name="{{ basename($f) }}"
                    @if(isFolder(basename($f)))
                        class="folder"
                    @endif
                    @if(isMedia(basename($f)))
                        data-media="media"
                    @endif
                >
                    <td style="border: 1px solid;padding:10px">{{basename($f)}}</td>
                </tr>
            @endforeach
        </table>
    </aside>
    <main style="width:-webkit-fill-available">
        <div class="container content text-center">
            @if(count($folders)===0 && count($files)=== 0)
                Nothing here yet..
            @endif
        </div>
    </main>
</div>

<form action="{{ route('navigate') }}" id="navForm" method="POST">
    @csrf
    <input type="hidden" id="navigator" name="path" >
</form>
<script>

    var contents = [];

    $(function(){
        $('tr[data-path]').on('click', function(){
            const { path, name } = this.dataset
            if( path.indexOf('.') === -1 ) {
                $('#navigator').val(path)
                $('#navForm').submit()
            }
        })
    })

    document.addEventListener("keydown", function(e) {
        if(e.key === 'Escape') {
            $('.close').click()
        }
    });
</script>
@endsection
