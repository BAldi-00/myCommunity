<?php

class Neighborhood
{
    public int $id;
    public string $name;
    public string $security_level;
    public ?string $description;

    public function __construct(array $row)
    {
        $this->id = $row["id"];
        $this->name = $row["name"];
        $this->security_level = $row["security_level"];
        $this->description = $row["description"] ?? null;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function update(PDO $pdo, string $name, string $security_level, ?string $description): bool
    {
        $query = $pdo->prepare("UPDATE neighborhoods SET name = ?, security_level = ?, description = ? WHERE id = ?");
        $ok = $query->execute([$name, $security_level, $description, $this->id]);

        if ($ok) {
            $this->name = $name;
            $this->security_level = $security_level;
            $this->description = $description;
        }

        return $ok;
    }

    public function delete(PDO $pdo): bool
    {
        $query = $pdo->prepare("DELETE FROM neighborhoods WHERE id = ?");
        return $query->execute([$this->id]);
    }
}