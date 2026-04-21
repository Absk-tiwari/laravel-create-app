@extends('layouts.default')

@section('content')
<!-- <link rel="stylesheet" href="{{ asset('css/style.css') }}"> -->
@php
$lastSegment = collect(Request::segments())->last();
@endphp

<style>
    .d-flex input {
        margin-left: 10px;
    }

    .form-group label {
        margin-bottom: 0px;
    }

    .migration .d-flex.w-100 {
        justify-content: space-around;
    }

    iconify-icon,
    label {
        cursor: pointer;
    }
</style>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a class="text-decoration-none" href="{{ url('/') }}"> Home </a></li>
        <li class="breadcrumb-item">
            <a class="text-decoration-none" href="{{url("open-project/".$lastSegment)}}"> {{$lastSegment}} </a>
        </li>
        <li class="breadcrumb-item"><a class="text-decoration-none" href="#"> Migrations </a></li>
    </ol>
</nav>

<div class="content-wrapper">
    <div class="row" style="gap:20px">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table-hover table-bordered table">
                            <thead>
                                <tr>
                                    <th>Table</th>
                                    <th>Columns</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($modules as $k => $module)
                                <tr id="{{$k}}">
                                    <td>{{ $keys[$module] }}</td>
                                    <td style="max-width: 400px;word-spacing:21.4px;text-wrap:initial">
                                        <div>{{ implode(", ",$columns[$module]??[]) }}</div>
                                    </td>
                                    <td>
                                        <button
                                            class="btn btn-sm btn-success"
                                            data-columns="{{implode(",",$columns[$module])??''}}"
                                            data-module="{{ $module }}"
                                            data-table="{{ $keys[$module] }}"
                                            onclick="defineModule(this)">
                                            {{ isset($columns[$module])?"Modify":"Add" }}
                                        </button>
                                        <button
                                            data-migration="{{ $module }}"
                                            data-action-type="migrate"
                                            class="btn btn-primary btn-rounded btn-sm migration ms-2">
                                            <span class="text">Migrate</span>
                                            <span id="btnSpinner"
                                                class="spinner-border spinner-border-sm ms-2" style="display:none;">
                                            </span>
                                        </button>
                                        <button
                                            data-migration="{{ $module }}"
                                            data-action-type="delete"
                                            data-type="file"
                                            data-index="{{ $k }}"
                                            data-path="{{ "$root/database/migrations/$module" }}"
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
                </div>
            </div>
        </div>
        <div class="col-8">
            <table class="table table-hover" id="Table"></table>
        </div>
    </div>
</div>

<button class="d-none migrations" data-toggle="modal" data-target="#def"></button>

<div class="modal" id="def">
    <div class="modal-dialog">
        <div class="modal-content migration-modal">
            <form action="" id="defCol">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <b></b> &nbsp;&nbsp; Migration columns
                    </h5>
                </div>
                <div class="modal-body migration">
                    <div class="row">
                        @csrf
                        <input type="hidden" name="project" value="{{$lastSegment}}">
                        <input type="hidden" name="module" value="{{$lastSegment}}">
                    </div>
                    <div class="container">
                        <div class="d-flex w-100">
                            <div class="form-group d-flex">
                                <label for="hasID"><b>ID</b></label>
                                <input type="checkbox" id="hasID" name="id" class="input" checked>
                            </div>
                            <div class="form-group d-flex">
                                <label for="timestamps"><b>Timestamps</b></label>
                                <input type="checkbox" name="timestamps" id="timestamps" class="input" checked>
                            </div>
                            <div class="form-group d-flex">
                                <label for="hasView"><b>Create views</b></label>
                                <input type="checkbox" name="view" id="hasView">
                            </div>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-8">
                            <input class="w-100 form-control type-column" placeholder="Type columns"
                                name="columns[]" style="border-radius:20px;height:1rem;background:#edf0f1;padding:15px;margin-left:40px" />
                        </div>
                        <div class="col-2 offset-2 ">
                            <button
                                class="btn btn-secondary btn-sm btn-rounded"
                                type="button" id="cleaner"
                                onclick="{
                                    document.querySelector('.column-details').innerHTML='';
                                    COLUMNS=[];
                                }"
                            >
                                Clear All
                            </button>
                        </div>
                        <div style="text-align: center;width:77%">
                            <small style="font-size:12px">Press `Enter` to add, separate with space to create enum, link with `-` for default values</small>
                        </div>
                    </div>
                    <div class="container p-4">
                        <div class="column-details"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-rounded btn-success">Done</button>
                    <button type="button" data-dismiss="modal" style="border:1px solid gray" class="btn btn-gray btn-rounded close">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    projectName = projectName ? projectName : "{{ $lastSegment }}";
    let COLUMNS = [];

    const tables = @json($tables);
    const migrations = @json($keys);

    var tableData = Object.keys(tables).map(function(table) {
        return {
            table: table,
            columns: tables[table]
        };
    });

    const colTypes = [
        'string',
        'text',
        'integer',
        'unsignedBigInteger',
        'boolean',
        'date',
        'datetime',
        'time',
        'timestamp',
        'float',
        'double',
        'decimal',
        'binary',
        'enum',
        'json'
    ];

    const numTypes = [
        'integer',
        'unsignedBigInteger',
        'float',
        'double',
        'decimal'
    ];

    function revive() {
        $('.column-details .also-2').each(function(i, elem) {
            $(elem).select2({
                tags: true,
                dropdownParent: $('.modal')
            });
        });

    }

    function getType(col, needValue = false) {

        let type = 'string';
        let sp = col.split(" ");
        let values = [];
        if (sp.length > 1) {
            type = "enum";
            values = sp[1].split("-");
        }
        if (needValue) {
            return [type, values.join(',')];
        }
        return type;
    }


    function fillRows(){

        const selectedValue = [];
        let details = '';
        [...COLUMNS].forEach(col => {

            const types = col.includes("_id") ? numTypes : colTypes;
            const [defaultType, values] = getType(col, true);
            const colName = col.split(" ")[0];
            if (values) {
                // this.value = defaultType;
                selectedValue.push(col.split(" ")[0]);
            } else {
                selectedValue.push(col);
            }

            details += `
                <div class="d-flex w-100 mt-2" data-key="${col}">
                    <b>${colName}</b>
                    <input type="text" name="types[${col}]" class="also-${col} form-control form-control-sm dl-input mx-2" list="type-${col}" placeholder="Select or type column type" value="${col.includes("_id")?'unsignedBigInteger': defaultType }">
                    <datalist id="type-${col}" class="also-${col}" name="types[${col}]">
                        ${types.map( type => `<option value="${type}">`).join('')}
                    </datalist>
                    <label class="d-flex align-items-center">
                        Nullable
                        <input type="checkbox" name="nullable[${col}]" class="mx-2">
                    </label>
                    <input value="${values}" placeholder="Default Value" name="values" class="form-control form-control-sm mx-2 dl-input"/>
                    <iconify-icon icon="mdi:close" class="fs-4 remove-col" data-column-name="${col}" onclick="removeRow(this)" />
                </div>
            `;
        });

        $('.column-details').html(details);
    }

    function act(e) {

        e.preventDefault();

        fillRows()
        revive();
        $('input[name="columns[]"]').val('');

    };

    let editingFile = null;

    function removeRow(el) {
        const {columnName} = el.dataset;
        document.querySelector(`div[data-key="${columnName}"]`)?.remove();
    }

    const defineModule = elem => {
        let {
            module,
            columns
        } = elem.dataset;
        $('.modal-title b').html(module.slice(0, -4));
        editingFile = module;
        const cols = columns.split(',');

        COLUMNS = [...cols].filter( ite => Boolean(ite)===true);

        fillRows();
        $('input[name="module"]').val(module.replace('.php', '').toLowerCase())
        $('.migrations').click()
    }

    $('#defCol').on('submit', function(e) {
        e.preventDefault();
        const columns = [];
        $('.column-details div.d-flex.w-100').each(function(i, line) {
            const field = line.querySelector('b').textContent;
            const col = {
                field,
                type: line.querySelector(`.also-${field}`)?.value,
                null: line.querySelector('input[type="checkbox"]')?.checked,
                default: line.querySelector('input[name="values"]')?.value
            }
            columns.push(col);
        });

        const ticks = {
            id: $('#hasID').prop('checked'),
            timestamps: $('#timestamps').prop('checked'),
            view: $('#hasView').prop('checked')
        }

        toServer({
            url: "{{ route('makeMigrations', ['name' => 'XYZ']) }}".replace('XYZ', projectName ),
            data: {
                ...ticks,
                module: migrations[editingFile],
                fileName: editingFile,
                columns: JSON.stringify(columns)
            },
            success: res => {
                console.log(res);
                if (res.status) {
                    $('#cleaner').click();
                    $('.close').click();
                    return success(res.message);
                }
                error(res.message ?? "Something went wrong!");
            }
        });

    });

    function format(columns) {
        var html = `<table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Field</th>
                        <th>Type</th>
                        <th>Null</th>
                        <th>Key</th>
                        <th>Default</th>
                        <th>Extra</th>
                    </tr>
                </thead>
            <tbody>`;

        columns.forEach(function(col) {
            html += `
            <tr>
                <td>${col.Field}</td>
                <td>${col.Type}</td>
                <td>${col.Null}</td>
                <td>${col.Key}</td>
                <td>${col.Default ?? ''}</td>
                <td>${col.Extra}</td>
            </tr>
        `;

        });
        html += `</tbody></table>`;

        return html;
    }

    var table = $('#Table').DataTable({
        data: tableData,
        columns: [{
                className: 'details-control',
                orderable: false,
                data: null,
                defaultContent: '<iconify-icon icon="mdi:chevron-right" class="fs-4"></iconify-icon>'
            },
            {
                data: "table",
                title: 'Table Name'
            }
        ],
        searching: false,
        paging: false
    });

    $('#Table tbody').on('click', 'td.details-control', function() {

        var tr = $(this).closest('tr');
        var row = table.row(tr);
        var icon = $(this).find('iconify-icon');

        if (row.child.isShown()) {

            row.child.hide();
            tr.removeClass('shown');
            icon.attr('icon', 'mdi:chevron-right');

        } else {
            row.child(format(row.data().columns)).show();
            tr.addClass('shown');
            icon.attr('icon', 'mdi:chevron-down');
        }

    });

    document.querySelector('.type-column').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            COLUMNS.push(e.target.value);
            act(e);
        }
    })
</script>
@endsection
