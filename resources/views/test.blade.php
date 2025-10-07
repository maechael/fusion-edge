@extends('layouts.master')

@section('title', $data['subject'])
@section('header', $data['title'])

@section('content')
<p>{!! $data['message'] !!}</p>

@endsection
<!-- <p style="text-align:center; margin:30px 0;">
    <a href="https://laravel.com" target="_blank"
       style="background:#000; color:#fff; padding:12px 25px; border-radius:5px; text-decoration:none;">
    </a>
</p> -->