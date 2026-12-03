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

    public function __construct(array $row)
    {
        $this->idItem = (int)($row["idItem"] ?? 0);
        $this->name = (string)($row["name"] ?? "");
        $this->category = (string)($row["category"] ?? "");
        $this->value = (float)($row["value"] ?? 0);
        $this->weight = (float)($row["weight"] ?? 0);
        $this->is_on_blackbuy = !empty($row["is_on_blackbuy"]);
        $this->user_id = (int)($row["user_id"] ?? 0);
        $this->house_id = isset($row["house_id"]) && $row["house_id"] !== null ? (int)$row["house_id"] : null;
        $this->house_name = isset($row["house_name"]) ? (string)$row["house_name"] : null;
        $this->neighborhood_name = isset($row["neighborhood_name"]) ? (string)$row["neighborhood_name"] : null;
        $this->author_name = isset($row["author_name"]) ? (string)$row["author_name"] : null;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function update(
        PDO $pdo,
        string $name,
        string $category,
        float $value,
        float $weight,
        int $is_on_blackbuy,
        ?int $house_id
    ): bool {
        $stmt = $pdo->prepare(
            "UPDATE items
             SET name = ?, category = ?, value = ?, weight = ?, is_on_blackbuy = ?, house_id = ?
             WHERE idItem = ? AND user_id = ?"
        );
        $ok = $stmt->execute([$name, $category, $value, $weight, $is_on_blackbuy, $house_id, $this->idItem, $this->user_id]);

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

    public function delete(PDO $pdo): bool
    {
        $stmt = $pdo->prepare("DELETE FROM items WHERE idItem = ? AND user_id = ?");
        return $stmt->execute([$this->idItem, $this->user_id]);
    }
}