@extends('layouts.default')
@section('content')

<ul>
    @foreach ($projects as $project)
        <li>
            <a href="{{ route('',['']) }}">{{$project}}</a>
        </li>
    @endforeach
</ul>
@endsection

