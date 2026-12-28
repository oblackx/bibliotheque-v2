@extends('layouts.app')

@section('contenu')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold">Mes notifications</h1>
        <a href="{{ route('espace.adherent') }}" class="btn btn-outline-secondary btn-sm">Retour</a>

        <div class="table-responsive mt-3">
            <table class="table table-striped align-middle">
                <thead>
                    <tr><th>Type</th><th>Message</th><th class="text-center">Lu le</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                    @foreach($notifications as $n)
                        <tr class="{{ !$n->lue ? 'table-info' : '' }}">
                            <td>{{ ucfirst($n->type) }}</td>
                            <td>{{ $n->message }}</td>
                            <td class="text-center">{{ $n->lue ? 'Oui' : 'Non' }}</td>
                            <td class="text-end">
                                @if(!$n->lue)
                                    <form method="POST" action="{{ route('espace.adherent.notifications.lue', $n->id) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary">Marquer lue</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Aucune notification.</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $notifications->links() }}
    </div>
</div>

@endsection
