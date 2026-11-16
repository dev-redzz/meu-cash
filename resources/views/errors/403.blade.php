@extends('errors.layout')

@section('code', '403')
@section('title', 'Você não tem acesso a esta página')
@section('message', $exception->getMessage() ?: 'Esta parte do sistema é só para o administrador da empresa.')
@section('hint', 'Precisa deste acesso? Peça ao administrador da sua empresa.')
