<?php
class House
{
    public ?int $id = null;
    public int $neighborhood_id = 0;
    public int $user_id = 0;
    public string $name = "";
    public string $difficulty = "Normale";
    public ?string $notes = null;
    public ?string $neighborhood_name = null;
    public ?string $author_name = null;

    public static function houseFromRow(object $row): self
    {
        $h = new self();

        if (isset($row->id)) {
            $h->id = (int)$row->id;
        }

        $h->neighborhood_id = (int)$row->neighborhood_id;
        $h->user_id = (int)$row->user_id;
        $h->name = $row->name;
        $h->difficulty = $row->difficulty ?? "Normale";
        $h->notes = $row->notes ?? null;
        $h->neighborhood_name = $row->neighborhood_name ?? null;
        $h->author_name = $row->author_name ?? null;

        return $h;
    }
}