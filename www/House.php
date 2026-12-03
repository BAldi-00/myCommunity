<?php

class House
{
    public int $id;
    public int $neighborhood_id;
    public int $user_id;
    public string $name;
    public string $difficulty;
    public ?string $notes;
    public ?string $neighborhood_name;
    public ?string $author_name;

    public function __construct(array $row)
    {
        $this->id = (int)($row["id"] ?? 0);
        $this->neighborhood_id = (int)($row["neighborhood_id"] ?? 0);
        $this->user_id = (int)($row["user_id"] ?? 0);
        $this->name = (string)($row["name"] ?? "");
        $this->difficulty = (string)($row["difficulty"] ?? "Normale");
        $this->notes = isset($row["notes"]) ? (string)$row["notes"] : null;
        $this->neighborhood_name = isset($row["neighborhood_name"]) ? (string)$row["neighborhood_name"] : null;
        $this->author_name = isset($row["author_name"]) ? (string)$row["author_name"] : null;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function update(PDO $pdo, int $neighborhood_id, string $name, string $difficulty, ?string $notes): bool
    {
        $stmt = $pdo->prepare(
            "UPDATE houses SET neighborhood_id = ?, name = ?, difficulty = ?, notes = ? WHERE id = ? AND user_id = ?"
        );
        $ok = $stmt->execute([$neighborhood_id, $name, $difficulty, $notes, $this->id, $this->user_id]);

        if ($ok) {
            $this->neighborhood_id = $neighborhood_id;
            $this->name = $name;
            $this->difficulty = $difficulty;
            $this->notes = $notes;
        }

        return $ok;
    }

    public function delete(PDO $pdo): bool
    {
        $stmt = $pdo->prepare("DELETE FROM houses WHERE id = ? AND user_id = ?");
        return $stmt->execute([$this->id, $this->user_id]);
    }
}