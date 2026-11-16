@extends('errors.layout')

@section('code', '419')
@section('title', 'A página ficou aberta por muito tempo')
@section('message', 'Por segurança, o formulário expirou. Nada foi salvo: volte, recarregue a página e envie de novo.')
@section('actions')
    <button type="button" class="btn btn-cta" data-error-back><span class="btn-cta-icon"><x-icon name="arrow-left" width="16" height="16" /></span>Voltar e tentar de novo</button>
    <a href="{{ url('/') }}" class="btn btn-light">Ir para o início</a>
@endsection
