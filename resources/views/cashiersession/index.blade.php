@extends('layouts.default')

@section('content')
<style>
    .chosen-product {align-items:center; border-radius:10px; min-height:80px; border-radius: 15px;border: 2px dashed gray;}
    .chosen-product .w-100{ justify-content: space-between; }
    .chosen-product .quantity {border:1px solid gray;border-radius:4px;background:#fafafa;padding:1px 3px}
    .chosen-product .w-100:last-child {margin-top:-27px!important}
    .card.success {
        border: 1px solid green;
        background-color: RGBA(249, 250, 251, var(--bg-opacity, 1));
        width: 100%;
        align-items: center;
        justify-content: center;
        padding: 15px;
        color: green;
    }
    .col-lg-6 .row .card { width:100%!important }
    .col-lg-6:last-child{
        width:45%;margin-left:5%
    }
    .chosen-product b{
        max-width: 280px;
    }
</style>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a class="text-decoration-none" href="{{ url('/') }}"> Home </a></li>
            <li class="breadcrumb-item"><a class="text-decoration-none" href="#"> cashiersessions </a></li>
        </ol>
    </nav>
    <!-- Body starts -->
    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th> cashiersession ID </th>
                                    <th> Gjh </th>

                                    <th> Action </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cashiersessions as $cashiersession)
                                    <tr>
                                        <td> $cashiersession->gjh </td>
                                        <td>
                                            <a type="button" class="text-decoration-none" data-id="{{$cashiersession->id}}" onclick="view(this)"> View </a>
                                        </td>
                                    </tr>
                                @endforeach
                                @if(count($cashiersessions)==0)
                                    <tr>
                                        <td colspan="7">
                                            <p class="text-danger text-center ">No cashiersessions yet</p>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                        {{ $cashiersessions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<button type="button" class="d-none openOrder" data-toggle="modal" data-target="#orderModal"></button>
<div class="modal fade" draggable="true" id="orderModal">
    <div class="modal-dialog">
        <div class="modal-content modal-md">
            <div class="modal-header justify-content-center">
                <h4 class="">cashiersession Details</h4>
            </div>
            <div class="modal-body">
                <div class="container">
                    <div class="col-lg-12" id="receipt">
                        <div class="container" style="background-color: white;padding-bottom:10px;border-radius:15px" >
                            <div class="row" style="display: flex;">
                                <div class="d-grid text-center w-100" style="justify-content:center">
                                </div>
                            </div>
                            <div class="row">
                                <div class="receipt" style="width:90%;background:#fff;margin-left:5%">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" style="border:1px solid gray" class="btn btn-gray close">Close</button>
            </div>
        </div>
    </div>
</div>
@php
@endphp
<script>

    function view(elem) {
        url =""
        url = url.replace('XYZ', elem.dataset.id)
        $.ajax({
            url,
            success: json => {
                console.log(json)
            }
        })
    }


    function writeHTML (data) {

    }
</script>


@endsection
