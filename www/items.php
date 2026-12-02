<?php
class Item
{
    public ?int $idItem = null;     //non va inserito nel form - viene messo da autoincrement
    public string $name = '';
    public string $category = '';
    public float $value = 0.0;
    public float $weight = 0.0;
    public bool $is_on_blackbuy = false;
    public int $user_id;
    public ?int $house_id = null;
    public ?string $author_name = null;
    public ?string $house_name = null;
    public ?string $neighborhood_name = null;

    public static function itemFromRow(object $row): self
    {
        $item = new self();

        //idItem da Row esiste e != null
        if (isset($row->idItem)) {
            $item->idItem = $row->idItem;
        }
        
        $item->name = $row->name;
        $item->category = $row->category;
        $item->value = $row->value;
        $item->weight = $row->weight;
        $item->is_on_blackbuy = $row->is_on_blackbuy;
        $item->user_id = $row->user_id;
        $item->house_id = isset($row->house_id) ? (int)$row->house_id : null;
        $item->author_name = $row->author_name ?? null;
        $item->house_name = $row->house_name ?? null;
        $item->neighborhood_name = $row->neighborhood_name ?? null;

        return $item;
    }
}