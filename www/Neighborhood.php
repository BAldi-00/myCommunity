<?php
class Neighborhood
{
    public ?int $id = null;
    public string $name = "";
    public string $security_level = "Media";
    public ?string $description = null;

    public static function neighborhoodFromRow(object $row): self
    {
        $n = new self();

        if (isset($row->id)) {
            $n->id = $row->id;
        }

        $n->name = $row->name;
        $n->security_level = $row->security_level ?? "Media";
        $n->description = $row->description ?? null;

        return $n;
    }
}