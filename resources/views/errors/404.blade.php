@extends('layouts.app')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-md-6 text-center">
        <div class="card border-warning">
            <div class="card-body p-5">
                <h1 class="card-title text-warning">404 - Page introuvable</h1>
                <p class="text-muted">La page demandée n'existe pas.</p>
                <a href="/" class="btn btn-primary">Revenir à l'accueil</a>
            </div>
        </div>
    </div>
</div>
@endsection
