#Journal des Décisions

## 30 novembre 2026 : Questions Sujettes

**Deux éditions d'un même roman sont-elles la même oeuvre ?**
Oui car un ouvrage se compose de ses éditions et ainsi on évite la répétition des titres et des auteurs.

**Peut-on réserver un document disponible uniquement dans l'autre site ?**
Oui, le membre sélectionne un site de retrait puis la copie est déplacée là-bas.

**Combien de temps un document réservé reste-t-il mis de côté ?**
5 jours à partir de sa disponibilité sur le site de retrait après ce délai la réservation expire et la suivante est traitée. Cette période permet aux membres de passer sans faire la queue.

**Comment représenter les auteurs multiples, traducteurs, illustrateurs ?**
Les auteurs sont associés à l'œuvre (plusieurs possibilités). Tous les autres rôles sont gérés grâce à la contribution associée à l'édition.

**Que faire si Open Library renvoie des données incomplètes ou différentes ?**
Les données du catalogue ne sont jamais mises à jour automatiquement. Les champs manquants sont laissés vides et le bibliothécaire les complète ou les valide.

## 30 novembre 2026 : Hypothèses Supplémentaires

- Un ouvrage peut être sans édition (actuellement ajouté).
- Un membre ne peut avoir qu'une seule abonnement actif.
- Un membre peut annuler sa réservation.
- La réservation concerne une édition précise.
- Il y a toujours un pénalité associé à un prêt ; le membre est donc retracé grâce à ce prêt.
- Le nombre de prorogations dépend du plan.
- Frais de retard : 1 DH par jour, jusqu'à 50 DH par prêt.
- Perdu : 150 DH. Endommagé : 50 DH.

## 1er décembre 2026 : Règles de circulation

- Pas de prêt ni de réservation sans abonnement en cours.
- Un prêt en retard ne peut pas être prolongé. Une prolongation ajoute la durée de la formule à la date prévue.
- La file d'attente suit la date de réservation. Si un exemplaire est libre, il est attribué immédiatement.
- Les 5 jours de mise de côté commencent à la disponibilité sur le site de retrait, donc après le transfert.
- Un exemplaire rendu sur un autre site sert d'abord la file ; sans réservation, il repart vers son site de rattachement.
- Pénalité de retard par jour calendaire, cumulable avec la perte ou la dégradation.
- Les pénalités impayées ne bloquent pas un nouveau prêt (le client ne l'a pas demandé).
- Accès simultanés : chaque opération verrouille l'édition concernée dans une transaction.
- L'expiration se lance chaque jour avec `app:expirer-reservations`, ou depuis le guichet.

## 1er décembre 2026 : Produit

- Le catalogue est public ; la réservation demande un compte.
- L'adhérent peut réserver, annuler et prolonger lui-même, avec les mêmes règles qu'au guichet.
- Les comptes sont créés par le personnel (pas d'inscription libre), car un abonnement est requis.
- Taux de rotation : prêts des 12 derniers mois divisés par le nombre d'exemplaires non perdus.
- « Jamais emprunté » se calcule par édition ; « les plus empruntés » par œuvre.
