@extends('errors.layout')

@section('code', '429')
@section('title', 'Muitas tentativas seguidas')
@section('message', 'Para proteger a sua conta, demos uma pausa. Aguarde um minuto e tente de novo.')
@section('actions')
    <button type="button" class="btn btn-cta" data-error-back><span class="btn-cta-icon"><x-icon name="arrow-left" width="16" height="16" /></span>Voltar</button>
@endsection
