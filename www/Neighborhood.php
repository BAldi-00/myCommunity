<?php

class Neighborhood
{
    public int $id;
    public string $name;
    public string $security_level;
    public ?string $description;

    public function __construct(array $row)
    {
        $this->id = (int)($row["id"] ?? 0);
        $this->name = (string)($row["name"] ?? "");
        $this->security_level = (string)($row["security_level"] ?? "Media");
        $this->description = isset($row["description"]) ? (string)$row["description"] : null;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function update(PDO $pdo, string $name, string $security_level, ?string $description): bool
    {
        $stmt = $pdo->prepare("UPDATE neighborhoods SET name = ?, security_level = ?, description = ? WHERE id = ?");
        $ok = $stmt->execute([$name, $security_level, $description, $this->id]);

        if ($ok) {
            $this->name = $name;
            $this->security_level = $security_level;
            $this->description = $description;
        }

        return $ok;
    }

    public function delete(PDO $pdo): bool
    {
        $stmt = $pdo->prepare("DELETE FROM neighborhoods WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
}