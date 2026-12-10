<?php

class Item
{
    public int $idItem;
    public string $name;
    public string $category;
    public float $value;
    public float $weight;
    public bool $is_on_blackbuy;
    public int $user_id;
    public ?int $house_id;
    public ?string $house_name;
    public ?string $neighborhood_name;
    public ?string $author_name;

    //per i voti per ogni oggetto
    public int $upVotes = 0;
    public int $downVotes = 0;
    public ?int $myVote = null;

    public function __construct(array $row)
    {
        $this->idItem = $row["idItem"];
        $this->name = $row["name"];
        $this->category = $row["category"];
        $this->value = $row["value"];
        $this->weight = $row["weight"];
        $this->is_on_blackbuy = (bool)$row["is_on_blackbuy"];
        $this->user_id = $row["user_id"];
        $this->house_id = $row["house_id"] ?? null;
        $this->house_name = $row["house_name"] ?? null;
        $this->neighborhood_name = $row["neighborhood_name"] ?? null;
        $this->author_name = $row["author_name"] ?? null;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function update(     //funct per modificare 
        PDO $pdo,
        string $name,
        string $category,
        float $value,
        float $weight,
        int $is_on_blackbuy,
        ?int $house_id
    ): bool {
        $query = $pdo->prepare(
            "UPDATE items
             SET name = ?, category = ?, value = ?, weight = ?, is_on_blackbuy = ?, house_id = ?
             WHERE idItem = ? AND user_id = ?"
        );
        $ok = $query->execute([$name, $category, $value, $weight, $is_on_blackbuy, $house_id, $this->idItem, $this->user_id]);

        if ($ok) {
            $this->name = $name;
            $this->category = $category;
            $this->value = $value;
            $this->weight = $weight;
            $this->is_on_blackbuy = (bool)$is_on_blackbuy;
            $this->house_id = $house_id;
        }

        return $ok;
    }

    public function delete(PDO $pdo): bool      //cancella oggetto, usato anche per controllare (true/false)
    {
        $query = $pdo->prepare("DELETE FROM items WHERE idItem = ? AND user_id = ?");
        return $query->execute([$this->idItem, $this->user_id]);
    }
}