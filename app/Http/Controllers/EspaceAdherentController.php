<?php

namespace App\Http\Controllers;

use App\Models\Adherent;
use App\Models\Emprunt;
use App\Models\Reservation;
use App\Models\Sanction;
use App\Models\Notification;
use App\Services\ReservationService;
use App\Services\EmpruntService;
use App\Services\NotificationService;
use App\Exceptions\RegleMetierException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Espace adhérent : mes emprunts, réservations, sanctions, notifications, profil.
 * Réservé au garde `adherent`.
 */
class EspaceAdherentController extends Controller
{
    public function index()
    {
        $adherent = Auth::guard('adherent')->user();

        $empruntsEnCours = $adherent->emprunts()->where('statut', 'en_cours')
            ->with('exemplaire.livre')->latest()->get();

        $reservationsActives = $adherent->reservations()
            ->whereIn('statut', ['en_attente', 'notifiee'])
            ->with('livre', 'exemplaire')->latest()->get();

        $sanctionsActives = $adherent->sanctions()
            ->where('type', 'exclusion')
            ->where('levee', false)
            ->latest()->get();

        $nbNonLues = (new NotificationService())->compterNonLues($adherent->id);
        $notificationsRecentes = $adherent->notifications()->latest()->limit(5)->get();

        return view('espace-adherent.index', compact(
            'adherent', 'empruntsEnCours', 'reservationsActives',
            'sanctionsActives', 'nbNonLues', 'notificationsRecentes'
        ));
    }

    public function mesEmprunts()
    {
        $adherent = Auth::guard('adherent')->user();
        $emprunts = $adherent->emprunts()
            ->with('exemplaire.livre')->latest()->get();

        return view('espace-adherent.mes-emprunts', compact('adherent', 'emprunts'));
    }

    public function prolonger(Request $request, Emprunt $emprunt)
    {
        if ($emprunt->adherent_id !== Auth::guard('adherent')->id()) {
            return response()->view('errors.403', [], 403);
        }

        try {
            (new EmpruntService())->prolonger($emprunt, Auth::guard('adherent')->user());

            return back()->with('successMsg', 'Prolongation effectuée.');
        } catch (RegleMetierException $e) {
            return back()->with('errorMsg', $e->getMessage());
        }
    }

    public function mesReservations()
    {
        $adherent = Auth::guard('adherent')->user();
        $reservations = $adherent->reservations()
            ->with('livre', 'exemplaire')->latest()->get();

        return view('espace-adherent.mes-reservations', compact('adherent', 'reservations'));
    }

    public function annulerReservation(Request $request, Reservation $reservation)
    {
        $adherent = Auth::guard('adherent')->user();

        try {
            (new ReservationService())->annuler($reservation, $adherent);

            return back()->with('successMsg', 'Réservation annulée.');
        } catch (RegleMetierException $e) {
            return back()->with('errorMsg', $e->getMessage());
        }
    }

    public function mesSanctions()
    {
        $adherent = Auth::guard('adherent')->user();
        $sanctions = $adherent->sanctions()->latest()->get();

        return view('espace-adherent.mes-sanctions', compact('adherent', 'sanctions'));
    }

    public function mesNotifications()
    {
        $adherent = Auth::guard('adherent')->user();
        $notifications = $adherent->notifications()->latest()->paginate(15);

        return view('espace-adherent.mes-notifications', compact('adherent', 'notifications'));
    }

    public function marquerLue(Request $request, Notification $notification)
    {
        $adherent = Auth::guard('adherent')->user();

        if ($notification->adherent_id !== $adherent->id) {
            return response()->view('errors.403', [], 403);
        }

        (new NotificationService())->marquerLue($notification);

        return back()->with('successMsg', 'Notification marquée comme lue.');
    }

    public function compterNonLues()
    {
        $adherent = Auth::guard('adherent')->user();
        $nb = (new NotificationService())->compterNonLues($adherent->id);

        return response()->json(['non_lues' => $nb]);
    }

    public function profil()
    {
        $adherent = Auth::guard('adherent')->user();

        return view('espace-adherent.profil', compact('adherent'));
    }
}
