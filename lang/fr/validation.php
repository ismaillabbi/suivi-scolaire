<?php

// Messages de validation (fr) : seulement les règles utilisées dans le projet.
return [
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'in' => 'La valeur de :attribute n\'est pas acceptée.',
    'exists' => 'La valeur de :attribute n\'existe pas.',
    'regex' => 'Le format de :attribute n\'est pas valide.',
    'unique' => 'La valeur de :attribute est déjà utilisée.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'date' => 'Le champ :attribute doit être une date.',
    'after' => 'Le champ :attribute doit être après :date.',
    'max' => [
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'between' => [
        'numeric' => 'Le champ :attribute doit être entre :min et :max.',
    ],
    'attributes' => [
        'nom' => 'nom',
        'note_max' => 'barème',
        'cycle_id' => 'cycle',
        'annee_id' => 'année',
        'filiere' => 'filière',
        'annee_scolaire' => 'année scolaire',
        'matiere_id' => 'matière',
        'coefficient' => 'coefficient',
        'date_debut' => 'date de début',
        'date_fin' => 'date de fin',
        'email' => 'adresse e-mail',
        'password' => 'mot de passe',
        'prenom' => 'prénom',
        'telephone' => 'téléphone',
        'role' => 'rôle',
        'langue' => 'langue',
        'date_naissance' => 'date de naissance',
        'classe_id' => 'classe',
        'parent_id' => 'parent',
        'lien' => 'lien',
        'enseignant_id' => 'enseignant',
    ],
    'before' => 'Le champ :attribute doit être avant :date.',
    'min' => [
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
];
