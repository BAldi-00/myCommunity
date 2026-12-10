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

    //voto
    public int $upVotes = 0;
    public int $downVotes = 0;
    public ?int $myVote = null;

    public function __construct(array $row)
    {
        $this->id = $row["id"];
        $this->neighborhood_id = $row["neighborhood_id"];
        $this->user_id = $row["user_id"];
        $this->name = $row["name"];
        $this->difficulty = $row["difficulty"];
        $this->notes = $row["notes"] ?? null;
        $this->neighborhood_name = $row["neighborhood_name"] ?? null;
        $this->author_name = $row["author_name"] ?? null;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function update(PDO $pdo, int $neighborhood_id, string $name, string $difficulty, ?string $notes): bool
    {
        $query = $pdo->prepare(
            "UPDATE houses SET neighborhood_id = ?, name = ?, difficulty = ?, notes = ? WHERE id = ? AND user_id = ?"
        );
        $ok = $query->execute([$neighborhood_id, $name, $difficulty, $notes, $this->id, $this->user_id]);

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
        $query = $pdo->prepare("DELETE FROM houses WHERE id = ? AND user_id = ?");
        return $query->execute([$this->id, $this->user_id]);
    }
}