```php
<?php
session_start();

// Supprimer les informations de connexion
$_SESSION = [];

// Détruire la session
session_destroy();

// Retourner à la page de connexion administrateur
header("Location: connexion.php");
exit;
?>
```