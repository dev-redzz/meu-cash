@extends('errors.layout')

@section('code', '503')
@section('title', 'Voltamos em instantes')
@section('message', 'O Meu Cash está sendo atualizado. Costuma levar menos de um minuto.')
@section('actions')
    <button type="button" class="btn btn-cta" data-error-reload><span class="btn-cta-icon"><x-icon name="refresh" width="16" height="16" /></span>Tentar de novo</button>
@endsection
