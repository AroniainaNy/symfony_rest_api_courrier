<?php
// src/Naming/CustomNamer.php
namespace App\Naming;

use Vich\UploaderBundle\Naming\NamerInterface;
use Vich\UploaderBundle\Mapping\PropertyMapping;
use Symfony\Component\HttpFoundation\File\File;

class CustomNamer implements NamerInterface
{
    public function name(object $object, PropertyMapping $mapping): string
    {
        // Obtenez le fichier à partir de l'objet
        $file = $mapping->getFile($object);

        if ($file instanceof File) {
            // Par exemple, créez un nom unique pour le fichier basé sur la date et l'extension
            $filename = uniqid('', true) . '.' . $file->guessExtension();
        } else {
            // Gestion du cas où le fichier n'est pas valide
            throw new \InvalidArgumentException('Le fichier n\'est pas valide.');
        }

        return $filename; // Retourne le nom de fichier souhaité
    }
}

