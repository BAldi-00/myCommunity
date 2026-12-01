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
    public string $author_name;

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
        $item->author_name = $row->author_name;

        return $item;
    }
}
