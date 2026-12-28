@extends('layouts.app')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-md-6 text-center">
        <div class="card border-danger">
            <div class="card-body p-5">
                <h1 class="card-title text-danger">403 - Accès interdit</h1>
                <p class="text-muted">Vous n'avez pas les droits nécessaires pour accéder à cette page.</p>
                <a href="/" class="btn btn-primary">Revenir à l'accueil</a>
            </div>
        </div>
    </div>
</div>
@endsection
