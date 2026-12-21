@extends('layouts.auth')

@section('title', 'Proteger minha conta')
@section('heading', 'Não foi você?')
@section('subtitle', 'Vamos tirar sua conta de todos os aparelhos, inclusive deste. Depois você cria uma senha nova.')

@section('content')
<form method="POST" action="{{ request()->fullUrl() }}">
    @csrf
    <p class="small text-muted mb-3">Conta: <b>{{ \Illuminate\Support\Str::mask($user->email, '•', 2, max(0, strpos($user->email, '@') - 2)) }}</b></p>
    <button type="submit" class="btn btn-danger btn-lg w-100">Sair de todos os aparelhos</button>
</form>

<p class="auth-switch"><a href="{{ route('login') }}">Foi eu, voltar para o login</a></p>
@endsection
