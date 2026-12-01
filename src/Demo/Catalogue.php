<?php

namespace App\Demo;

/** Titres utilisés par les données de démonstration. */
final class Catalogue
{
    /** @return list<array{string, ?string, string, 'livre'|'bd'|'dvd'}> titre, prénom, nom, support */
    public static function titres(): array
    {
        $lignes = <<<'TXT'
Les Misérables|Victor|Hugo|livre
Notre-Dame de Paris|Victor|Hugo|livre
Le Comte de Monte-Cristo|Alexandre|Dumas|livre
Les Trois Mousquetaires|Alexandre|Dumas|livre
L'Étranger|Albert|Camus|livre
La Peste|Albert|Camus|livre
La Boîte à merveilles|Ahmed|Sefrioui|livre
Le Passé simple|Driss|Chraïbi|livre
Les Boucs|Driss|Chraïbi|livre
La Nuit sacrée|Tahar|Ben Jelloun|livre
L'Enfant de sable|Tahar|Ben Jelloun|livre
Le Pain nu|Mohamed|Choukri|livre
Rêves de femmes|Fatima|Mernissi|livre
Léon l'Africain|Amin|Maalouf|livre
Samarcande|Amin|Maalouf|livre
Madame Bovary|Gustave|Flaubert|livre
L'Éducation sentimentale|Gustave|Flaubert|livre
Le Rouge et le Noir||Stendhal|livre
La Chartreuse de Parme||Stendhal|livre
Germinal|Émile|Zola|livre
L'Assommoir|Émile|Zola|livre
Au Bonheur des Dames|Émile|Zola|livre
Le Père Goriot|Honoré de|Balzac|livre
Eugénie Grandet|Honoré de|Balzac|livre
Bel-Ami|Guy de|Maupassant|livre
Une vie|Guy de|Maupassant|livre
Candide||Voltaire|livre
Le Petit Prince|Antoine de|Saint-Exupéry|livre
Vol de nuit|Antoine de|Saint-Exupéry|livre
Vingt mille lieues sous les mers|Jules|Verne|livre
Le Tour du monde en quatre-vingts jours|Jules|Verne|livre
Voyage au centre de la Terre|Jules|Verne|livre
La Condition humaine|André|Malraux|livre
Le Vieil Homme et la Mer|Ernest|Hemingway|livre
1984|George|Orwell|livre
La Ferme des animaux|George|Orwell|livre
Crime et Châtiment|Fiodor|Dostoïevski|livre
Les Frères Karamazov|Fiodor|Dostoïevski|livre
Anna Karénine|Léon|Tolstoï|livre
Cent ans de solitude|Gabriel|García Márquez|livre
L'Alchimiste|Paulo|Coelho|livre
Orgueil et Préjugé|Jane|Austen|livre
Jane Eyre|Charlotte|Brontë|livre
Frankenstein|Mary|Shelley|livre
Dracula|Bram|Stoker|livre
Fondation|Isaac|Asimov|livre
Dune|Frank|Herbert|livre
Fahrenheit 451|Ray|Bradbury|livre
Le Nom de la rose|Umberto|Eco|livre
Les Identités meurtrières|Amin|Maalouf|livre
Persepolis|Marjane|Satrapi|bd
Le Lotus bleu||Hergé|bd
Tintin au Tibet||Hergé|bd
Le Secret de La Licorne||Hergé|bd
Astérix le Gaulois|René|Goscinny|bd
Astérix et Cléopâtre|René|Goscinny|bd
Le Chat du rabbin|Joann|Sfar|bd
Maus|Art|Spiegelman|bd
Gaston|André|Franquin|bd
Les Schtroumpfs noirs||Peyo|bd
La Marque jaune|Edgar P.|Jacobs|bd
Blacksad|Juan|Díaz Canales|bd
Mafalda||Quino|bd
L'Arabe du futur|Riad|Sattouf|bd
Lucky Luke : Dalton City||Morris|bd
Corto Maltese|Hugo|Pratt|bd
Les Temps modernes|Charlie|Chaplin|dvd
La Ruée vers l'or|Charlie|Chaplin|dvd
Les Lumières de la ville|Charlie|Chaplin|dvd
Le Mécano de la General|Buster|Keaton|dvd
Metropolis|Fritz|Lang|dvd
Nosferatu|Friedrich W.|Murnau|dvd
Les Quatre Cents Coups|François|Truffaut|dvd
Jules et Jim|François|Truffaut|dvd
La Belle et la Bête|Jean|Cocteau|dvd
Ali Zaoua|Nabil|Ayouch|dvd
Les Chevaux de Dieu|Nabil|Ayouch|dvd
Casanegra|Nour-Eddine|Lakhmari|dvd
Le Voyage de Chihiro|Hayao|Miyazaki|dvd
Mon voisin Totoro|Hayao|Miyazaki|dvd
Les Sept Samouraïs|Akira|Kurosawa|dvd
Le Voleur de bicyclette|Vittorio|De Sica|dvd
TXT;

        return array_map(static function (string $ligne): array {
            [$titre, $prenom, $nom, $support] = explode('|', $ligne);

            return [$titre, '' === $prenom ? null : $prenom, $nom, $support];
        }, explode("\n", trim($lignes)));
    }
}
