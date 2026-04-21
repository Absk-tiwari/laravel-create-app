@extends('layouts.default', ['title' => $projectName])

@section('content')
<?php
    $projectName = collect(Request::segments())->last();
?>
@include('layouts.header')
<style>
    td:nth-child(2), th:nth-child(2){
        text-align: end!important;
    }
</style>
<div class="d-flex">
    <aside class="aside" style="max-height:90vh;place-content:center;overflow-y:scroll">
        <table>
            @foreach ($files as $key => $item)
            <?php
                $folder = !str_contains(basename($item), '.') && basename($item) !== 'artisan';
            ?>
            <tr
                data-path="{{$item}}"
                data-name="{{ basename($item) }}"
                @if($folder)
                class="its a folder"
                @else
                data-key="{{$key}}"
                @endif
                onclick="navigate(this)">
                <td style="border: 1px solid;padding:10px">
                    {{basename($item)}}
                </td>
            </tr>
            @endforeach
        </table>
    </aside>
    <main style="width: -webkit-fill-available;">
        <div class="container mt-4">

            <div class="mx-3">
                <a href="{{ route('createMigrations',['name' => $projectName]) }}"
                class="btn btn-success position-fixed btn-rounded shadowed fs-3"
                style="bottom:90px;right:80px">
                    Go to Schema
                </a>
            </div>
            <form action="" id="def">
                @csrf
                <div class="container-fluid d-flex gap-5">
                    <div class="col-7">
                        <div class="card shadow-lg">
                            <div class="card-body mt-3">
                                <div class="row">
                                    <div class="col-9">
                                        <input type="hidden" name="project" value="{{$projectName}}">
                                        <select name="modules[]" data-placeholder="Add Modules" class="form-control select2" multiple>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <button type="submit" style="border-radius: 0px 10px 10px 0px;" class="btn btn-light btn-sm"> Create </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @if($modules)
                        <div class="table-responsive shadow-lg mt-5 " style="border-radius:20px;padding:15px">
                            <table class="table table-hover table-bordered" >
                                <thead >
                                    <tr>
                                        <th> Available Modules (Controllers)</th>
                                        <th> Action </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($modules as $k => $m)
                                    <tr id="{{ $k }}">
                                        <td>{{ $m }}</td>
                                        <td>
                                            <button type="button" data-name="{{$m}}" onclick="viewCode(this)" class="btn btn-sm btn-primary ms-3"> View Code </button>
                                            <button
                                                type="button"
                                                data-action-type="delete"
                                                data-type="file"
                                                data-index="{{ $k }}"
                                                {{ $m === 'Controller.php' ? 'disabled' : '' }}
                                                data-path="{{ "$root/app/Http/Controllers/$m" }}"
                                                class="btn btn-danger btn-rounded btn-sm migration ms-2">
                                                <span class="text">Delete</span>
                                                <span id="btnSpinner"
                                                    class="spinner-border spinner-border-sm ms-2" style="display:none;">
                                                </span>
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>
                    <div class="col-4">
                        <div class="card shadowed" style="border:2px solid gray">
                            <div class="card-header" style="border-bottom: 1px solid lightgray;">
                                <h5 class="card-title mt-0 mb-0">Database details</h5>
                            </div>
                            <div class="card-body list-wrapper" >
                                @if($dbDetails)
                                <ul>
                                    @foreach ($dbDetails as $key => $value)
                                    <li class="todo-list-rounded editable" data-key="{{ $key }}" data-edit-file=".env">
                                        <strong>{{ $key }}:</strong>&nbsp;&nbsp;
                                        <input
                                            type="text"
                                            value="{{ $value }}"
                                            readonly
                                            class="readonly form-control"
                                        >
                                        <button class="btn-sm btn btn-primary" type="button" style="display:none">Done</button>
                                    </li>
                                    @endforeach
                                </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        </div>
    </main>
</div>
<form action="{{ route('navigate') }}" id="navForm" method="POST">
    @csrf
    <input type="hidden" name="path" value="" id="navigator">
    <input type="hidden" name="name" value="" id="projectName">
</form>

<script>

    function navigate(el) {
        const {
            path,
            name
        } = el.dataset
        if (path.indexOf('.') === -1) {
            $('#navigator').val(path)
            $('#projectName').val(name)
            $('#navForm').submit()
        }
    }

    $('#def').on('submit', function(e) {
        e.preventDefault();
        let name = "{{ request()->url() }}".split('/')
        name = name[name.length - 1]
        // return
        $.ajax({
            url: "{{route('createModules')}}",
            type: 'POST',
            data: $('#def').serialize(),
            success: res => {
                if (res.status) {
                    a = document.createElement('a')
                    URI = "{{ route('createMigrations',['name'=> 'XXX']) }}";
                    URI = URI.replace('XXX', name);
                    a.href = URI
                    a.click();
                } else {
                    error(res.message)
                }
            }
        });

    })
</script>
@endsection
