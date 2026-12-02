<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\ClotureCaisse;
use App\Models\Commande;
use App\Models\Devis;
use App\Models\TransfertStock;
use App\Models\User;
use App\Models\Vente;

class PdfService
{
    public function __construct(private readonly CreditService $creditService)
    {
    }

    public function genererDocument(string $type, int $id, User $user): array
    {
        $lignes = match ($type) {
            'recu', 'facture' => $this->lignesVente($id, $user, strtoupper($type)),
            'devis' => $this->lignesDevis($id, $user),
            'commande' => $this->lignesCommande($id, $user),
            'transfert' => $this->lignesTransfert($id, $user),
            'cloture' => $this->lignesCloture($id, $user),
            'livraison' => $this->lignesLivraison($id, $user),
            'dette' => $this->lignesDette($id, $user),
            default => throw new MetierException("Type de document inconnu : {$type}.", 'DOCUMENT_INCONNU', 404),
        };

        return [
            'filename' => "{$type}-{$id}.pdf",
            'content' => $this->buildSimplePdf($lignes),
        ];
    }

    private function verifierAgence(?int $agenceId, User $user): void
    {
        if (! $user->isAdmin() && $agenceId !== $user->agence_id) {
            throw new MetierException('Accès refusé à ce document.', 'ACCES_REFUSE', 403);
        }
    }

    private function lignesVente(int $id, User $user, string $titre): array
    {
        $vente = Vente::with(['agence', 'client', 'lignes.produit'])->findOrFail($id);
        $this->verifierAgence($vente->agence_id, $user);

        $out = [
            "QUINCAILLERIE PRO BENIN - {$titre}",
            "Numero : {$vente->numero}",
            'Agence : ' . ($vente->agence?->nom ?? '-'),
            'Date : ' . ($vente->date_vente?->format('d/m/Y H:i') ?? '-'),
            'Client : ' . ($vente->client?->nom ?? 'Client comptant'),
            'Mode : ' . $vente->mode_paiement . ' | Statut : ' . $vente->statut,
            '----------------------------------------',
        ];

        foreach ($vente->lignes as $l) {
            $nom = $l->produit?->nom ?? 'Produit';
            $out[] = "{$nom} x{$l->quantite} @ {$l->prix_unitaire} = {$l->montant_ligne} FCFA";
        }

        $out[] = '----------------------------------------';
        $out[] = "Montant brut : {$vente->montant_brut} FCFA";
        $out[] = "Remise : {$vente->montant_remise} FCFA";
        $out[] = "TOTAL A PAYER : {$vente->montant_total} FCFA";

        return $out;
    }

    private function lignesDevis(int $id, User $user): array
    {
        $devis = Devis::with(['agence', 'client', 'lignes.produit'])->findOrFail($id);
        $this->verifierAgence($devis->agence_id, $user);

        $out = [
            'QUINCAILLERIE PRO BENIN - DEVIS',
            "Numero : {$devis->numero}",
            'Agence : ' . ($devis->agence?->nom ?? '-'),
            'Date : ' . $devis->date_devis->format('d/m/Y') . ' | Validite : ' . $devis->date_validite->format('d/m/Y'),
            'Client : ' . ($devis->client?->nom ?? '-'),
            '----------------------------------------',
        ];

        foreach ($devis->lignes as $l) {
            $out[] = ($l->produit?->nom ?? 'Produit') . " x{$l->quantite} @ {$l->prix_unitaire} = {$l->montant_ligne} FCFA";
        }

        $out[] = '----------------------------------------';
        $out[] = "TOTAL DEVIS : {$devis->montant_total} FCFA";

        return $out;
    }

    private function lignesCommande(int $id, User $user): array
    {
        $cmd = Commande::with(['agence', 'fournisseur', 'lignes.produit'])->findOrFail($id);
        $this->verifierAgence($cmd->agence_id, $user);

        $out = [
            'QUINCAILLERIE PRO BENIN - BON DE COMMANDE',
            "Numero : {$cmd->numero}",
            'Fournisseur : ' . ($cmd->fournisseur?->nom ?? '-'),
            'Agence : ' . ($cmd->agence?->nom ?? '-'),
            'Date : ' . $cmd->date_commande->format('d/m/Y') . ' | Statut : ' . $cmd->statut,
            '----------------------------------------',
        ];

        foreach ($cmd->lignes as $l) {
            $out[] = ($l->produit?->nom ?? 'Produit') . " cmd:{$l->quantite_commandee} recu:{$l->quantite_recue} @ {$l->prix_unitaire} FCFA";
        }

        return $out;
    }

    private function lignesTransfert(int $id, User $user): array
    {
        $t = TransfertStock::with(['produit', 'agenceSource', 'agenceDestination'])->findOrFail($id);
        if (! $user->isAdmin() && ! in_array($user->agence_id, [$t->agence_source_id, $t->agence_destination_id], true)) {
            throw new MetierException('Accès refusé à ce document.', 'ACCES_REFUSE', 403);
        }

        return [
            'QUINCAILLERIE PRO BENIN - BON DE TRANSFERT',
            "Numero : {$t->numero}",
            'Produit : ' . ($t->produit?->nom ?? '-'),
            "Quantite : {$t->quantite}",
            'Source : ' . ($t->agenceSource?->nom ?? '-'),
            'Destination : ' . ($t->agenceDestination?->nom ?? '-'),
            "Statut : {$t->statut}",
        ];
    }

    private function lignesCloture(int $id, User $user): array
    {
        $c = ClotureCaisse::with(['agence', 'user'])->findOrFail($id);
        $this->verifierAgence($c->agence_id, $user);

        return [
            'QUINCAILLERIE PRO BENIN - RAPPORT DE CAISSE',
            'Agence : ' . ($c->agence?->nom ?? '-'),
            'Date cloture : ' . $c->date_cloture->format('d/m/Y'),
            'Caissier : ' . ($c->user?->nom ?? '-'),
            '----------------------------------------',
            "Total Especes : {$c->total_especes} FCFA",
            "Total Mobile Money : {$c->total_mobile_money} FCFA",
            "Total Credit : {$c->total_credit} FCFA",
            "Total Depenses : {$c->total_depenses} FCFA",
            "BENEFICE NET : {$c->benefice_net} FCFA",
        ];
    }

    private function lignesLivraison(int $id, User $user): array
    {
        $bl = BonLivraison::with(['vente.agence', 'vente.client', 'vente.lignes.produit'])->findOrFail($id);
        $this->verifierAgence($bl->vente?->agence_id, $user);

        $out = [
            'QUINCAILLERIE PRO BENIN - BON DE LIVRAISON',
            "Numero : {$bl->numero}",
            'Vente : ' . ($bl->vente?->numero ?? '-'),
            "Adresse : {$bl->adresse_livraison}",
            'Livreur : ' . ($bl->nom_livreur ?? '-') . ' | Chauffeur : ' . ($bl->chauffeur ?? '-'),
            'Immatriculation : ' . ($bl->immatriculation ?? '-'),
            "Frais livraison : {$bl->frais_livraison} FCFA | Statut : {$bl->statut}",
            '----------------------------------------',
        ];

        foreach ($bl->vente?->lignes ?? [] as $l) {
            $out[] = ($l->produit?->nom ?? 'Produit') . " x{$l->quantite}";
        }

        return $out;
    }

    private function lignesDette(int $clientId, User $user): array
    {
        $client = Client::findOrFail($clientId);
        $agenceId = $user->isAdmin() ? null : $user->agence_id;
        $dettes = $this->creditService->dettesClient($client, $agenceId);

        $out = [
            'QUINCAILLERIE PRO BENIN - RELEVE DE DETTE',
            "Client : {$client->nom}",
            "Total dettes : {$dettes['total_dettes']} FCFA",
            "Total paye : {$dettes['total_paye']} FCFA",
            "RESTE DU : {$dettes['reste_du']} FCFA",
            '----------------------------------------',
        ];

        foreach ($dettes['ventes_credit'] as $v) {
            $out[] = "{$v['numero']} | Total: {$v['montant_total']} | Paye: {$v['total_paye']} | Solde: {$v['solde_restant']} FCFA";
        }

        return $out;
    }

    /**
     * Génère un PDF 1.4 valide sans dépendance externe.
     */
    private function buildSimplePdf(array $lines): string
    {
        $streamLines = ["BT", "/F1 11 Tf", "40 780 Td", "15 TL"];
        foreach ($lines as $index => $line) {
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $line) ?: $line;
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
            $streamLines[] = $index === 0 ? "({$escaped}) Tj" : "T* ({$escaped}) Tj";
        }
        $streamLines[] = "ET";
        $stream = implode("\n", $streamLines);

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
            4 => "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($objects as $num => $_) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
