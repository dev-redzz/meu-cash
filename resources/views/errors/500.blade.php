@extends('errors.layout')

@section('code', '500')
@section('title', 'Algo deu errado do nosso lado')
@section('message', 'O erro foi registrado e a equipe do Meu Cash já foi avisada. Seus dados estão guardados.')
@section('actions')
    <button type="button" class="btn btn-cta" data-error-reload><span class="btn-cta-icon"><x-icon name="refresh" width="16" height="16" /></span>Tentar de novo</button>
    <button type="button" class="btn btn-light" data-error-back><x-icon name="arrow-left" width="16" height="16" /> Voltar</button>
@endsection
@section('hint', 'Se continuar acontecendo, espere alguns minutos antes de tentar outra vez.')
