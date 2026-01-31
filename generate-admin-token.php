<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Créer un token admin pour les tests
$admin = \App\Models\User::where('email', 'admin@joyce.local')->first();

if ($admin) {
    $token = $admin->createToken('admin-token')->plainTextToken;
    echo "Token admin généré:\n";
    echo $token . "\n\n";
    echo "Utilisez ce token dans le localStorage avec la clé 'joyce_admin_token'\n";
    echo "Ou testez avec curl:\n";
    echo "curl -H 'Authorization: Bearer $token' http://127.0.0.1:8000/api/admin/me\n";
} else {
    echo "Aucun admin trouvé avec l'email admin@joyce.local\n";
}
