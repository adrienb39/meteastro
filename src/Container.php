<?php

namespace App;

/**
 * Mini-conteneur d'injection de dépendances avec autowiring par réflexion.
 *
 * Ordre de résolution d'un paramètre de constructeur :
 *   1. binding spécifique « Classe::$param »   (ex. 'App\Service\UploadManager::$uploadDir')
 *   2. type objet (classe, ou une des classes d'un type union) résolu par le conteneur
 *   3. binding par nom « $param »              (ex. '$entityManager', '$smtpHost')
 *   4. valeur par défaut du paramètre
 *   5. null si le type l'autorise
 *   sinon : exception explicite avec la chaîne de dépendances.
 *
 * Usage :
 *   $c->set(Foo::class, fn(Container $c) => new Foo(...));  // fabrique
 *   $c->value('$smtpHost', 'smtp.example.com');             // valeur scalaire
 *   $c->get(Foo::class);                                    // instance partagée
 */
final class Container
{
    /** @var array<string, mixed> Services déjà construits (partagés). */
    private array $instances = [];

    /** @var array<string, callable(self): mixed> */
    private array $bindings = [];

    /** @var string[] Pile des identifiants en cours de résolution. */
    private array $resolving = [];

    /** Déclare une fabrique ; elle reçoit le conteneur et n'est appelée qu'une fois. */
    public function set(string $id, callable $factory): void
    {
        $this->bindings[$id] = $factory;
        unset($this->instances[$id]);
    }

    /** Déclare une valeur toute faite (scalaire, tableau, objet). */
    public function value(string $id, mixed $value): void
    {
        $this->set($id, static fn() => $value);
    }

    /** Vrai si un binding existe ou si la classe peut être instanciée par autowiring. */
    public function has(string $id): bool
    {
        if (isset($this->bindings[$id]) || array_key_exists($id, $this->instances)) {
            return true;
        }

        return class_exists($id) && (new \ReflectionClass($id))->isInstantiable();
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (in_array($id, $this->resolving, true)) {
            throw new \LogicException(
                'Dépendance circulaire : ' . implode(' → ', [...$this->resolving, $id])
            );
        }

        $this->resolving[] = $id;

        try {
            $service = isset($this->bindings[$id])
                ? ($this->bindings[$id])($this)
                : $this->autowire($id);
        } finally {
            array_pop($this->resolving);
        }

        return $this->instances[$id] = $service;
    }

    // -------------------------------------------------------------------
    // Autowiring
    // -------------------------------------------------------------------

    private function autowire(string $class): object
    {
        if (!class_exists($class)) {
            throw new \LogicException($this->message(
                interface_exists($class)
                    ? "{$class} est une interface : déclarez son implémentation avec set()."
                    : "Service introuvable : {$class} (classe inexistante ou binding manquant)."
            ));
        }

        $ref = new \ReflectionClass($class);

        if (!$ref->isInstantiable()) {
            throw new \LogicException($this->message("{$class} n'est pas instanciable : déclarez-la avec set()."));
        }

        $args = [];
        foreach ($ref->getConstructor()?->getParameters() ?? [] as $param) {
            if ($param->isVariadic()) {
                break;
            }
            $args[] = $this->resolveParameter($param, $class);
        }

        return $ref->newInstanceArgs($args);
    }

    private function resolveParameter(\ReflectionParameter $param, string $owner): mixed
    {
        $name = $param->getName();

        // 1. Binding propre à cette classe
        $ownerKey = $owner . '::$' . $name;
        if (isset($this->bindings[$ownerKey])) {
            return $this->get($ownerKey);
        }

        // 2. Type objet : classe/interface connue du conteneur
        foreach ($this->objectTypes($param) as $typeName) {
            if ($this->has($typeName)) {
                return $this->get($typeName);
            }
        }

        // 3. Binding par nom
        if (isset($this->bindings['$' . $name])) {
            return $this->get('$' . $name);
        }

        // 4. Valeur par défaut, 5. null autorisé
        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();
        }

        if ($param->allowsNull()) {
            return null;
        }

        throw new \LogicException($this->message(
            "Impossible d'injecter \${$name} dans {$owner} : déclarez {$owner} avec set(), "
            . "ou '\${$name}' / '{$ownerKey}' avec value()."
        ));
    }

    /** @return string[] Noms des types non scalaires d'un paramètre (gère les types union). */
    private function objectTypes(\ReflectionParameter $param): array
    {
        $type = $param->getType();

        $types = match (true) {
            $type instanceof \ReflectionNamedType => [$type],
            $type instanceof \ReflectionUnionType => $type->getTypes(),
            default => [],
        };

        $names = [];
        foreach ($types as $t) {
            if ($t instanceof \ReflectionNamedType && !$t->isBuiltin()) {
                $names[] = $t->getName();
            }
        }

        return $names;
    }

    /** Ajoute la chaîne de résolution en cours au message d'erreur. */
    private function message(string $text): string
    {
        return $this->resolving === []
            ? $text
            : $text . ' (chaîne : ' . implode(' → ', $this->resolving) . ')';
    }
}