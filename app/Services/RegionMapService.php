<?php

namespace OGame\Services;

use Illuminate\Support\Facades\Date;
use OGame\Enums\BaseRelation;
use OGame\Enums\BaseStage;
use OGame\Enums\Climate;
use OGame\Models\Installation;

/**
 * Illustrated map of a region: a landscape in two halves with one plot per location,
 * on which each base is drawn according to how developed it is.
 *
 * Positions and sizes are percentages of the whole landscape, ready to use in CSS.
 */
class RegionMapService
{
    public function __construct(private BuddyService $buddyService)
    {
    }

    /**
     * Everything the page needs to draw a region.
     *
     * @param array<int, PlanetService> $bases Bases of the region by location.
     * @return array{landscape: array<int, string>, locations: array<int, array<string, mixed>>, installation: array<string, mixed>|null}
     */
    public function build(Climate $climate, array $bases, PlayerService $viewer, int $locations, Installation|null $installation = null): array
    {
        $name = (string)config("region.climates.{$climate->value}");
        $scene = config("region.scenes.{$name}");

        $result = [];
        foreach (array_slice($scene['plots'], 0, $locations) as $index => $plot) {
            $position = $index + 1;
            $base = $bases[$position] ?? null;
            $stage = $this->stage($base);
            $relation = $base !== null && $stage !== BaseStage::Free ? $this->relation($base, $viewer) : null;

            $result[] = [
                'position' => $position,
                'stage' => $stage->value,
                'stageName' => $stage->getName(),
                'owner' => $relation !== null ? $base?->getPlayer()?->getUsername(false) : null,
                'relation' => $relation?->value,
                'relationName' => $relation?->getName(),
                'area' => $this->area($scene, $plot),
                'label' => $this->label($scene, $plot, $stage),
                'pieces' => $this->pieces($name, $scene, $plot, $stage, $base),
            ];
        }

        return [
            'landscape' => $this->landscape($name, $scene, $installation),
            'locations' => $result,
            'installation' => $installation === null ? null : $this->installation($name, $scene, $installation),
        ];
    }

    /**
     * The two halves of the landscape. It can have others for regions with an installation, in
     * ruins or repaired, and for those without any.
     *
     * @param array<string, mixed> $scene
     * @return array<int, string>
     */
    private function landscape(string $name, array $scene, Installation|null $installation): array
    {
        $variant = array_values(array_intersect($this->variants($installation), $scene['landscapes']))[0] ?? null;
        $folder = "img/regions/{$name}" . ($variant === null ? '' : "/{$variant}");

        return [asset("{$folder}/west.webp"), asset("{$folder}/east.webp")];
    }

    /**
     * Where the installation of a region can be selected, and its picture if there is one.
     *
     * @param array<string, mixed> $scene
     * @return array{area: array<string, float>, label: array{left: float, top: float}, photo: string|null}
     */
    private function installation(string $name, array $scene, Installation $installation): array
    {
        ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height, 'label' => $label, 'photos' => $photos] = $scene['installation'];
        $photo = array_values(array_intersect($this->variants($installation), $photos))[0] ?? null;

        return [
            'area' => [
                'left' => $this->percent($x, $scene['width']),
                'top' => $this->percent($y, $scene['height']),
                'width' => $this->percent($width, $scene['width']),
                'height' => $this->percent($height, $scene['height']),
            ],
            'label' => ['left' => $this->percent($x + $label[0], $scene['width']), 'top' => $this->percent($y + $label[1], $scene['height'])],
            'photo' => $photo === null ? null : asset("img/regions/{$name}/installations/{$photo}.webp"),
        ];
    }

    /**
     * Names of the images that suit a region, the best one first.
     *
     * @return array<int, string>
     */
    private function variants(Installation|null $installation): array
    {
        if ($installation === null) {
            return ['none'];
        }
        $isRepaired = $installation->levelAt((int)Date::now()->timestamp) > 0;

        return [$installation->type->value . ($isRepaired ? '-repaired' : '-ruins'), $installation->type->value];
    }

    /**
     * The platform of the pirates, off the coast. The coordinates of its label are those of the flags.
     *
     * @return array{src: string, left: float, top: float, width: float, label: array{left: float, top: float}}
     */
    public function platform(Climate $climate): array
    {
        $name = (string)config("region.climates.{$climate->value}");
        $scene = config("region.scenes.{$name}");
        ['x' => $x, 'y' => $y, 'width' => $width, 'label' => $label] = $scene['platform'];

        return [
            'src' => asset("img/regions/{$name}/platform.webp"),
            'left' => $this->percent($x, $scene['width']),
            'top' => $this->percent($y, $scene['height']),
            'width' => $this->percent($width, $scene['width']),
            'label' => ['left' => $this->percent($x + $label[0], $scene['width']), 'top' => $this->percent($y + $label[1], $scene['height'])],
        ];
    }

    /**
     * Stage of a location, from the share of building plots in use.
     */
    public function stage(PlanetService|null $base): BaseStage
    {
        if ($base === null || $base->isDestroyed()) {
            return BaseStage::Free;
        }

        $used = 100 * $base->getBuildingCount() / max(1, $base->getPlanetFieldMax());

        return match (true) {
            $used >= config('region.stages.complete') => BaseStage::Complete,
            $used >= config('region.stages.developing') => BaseStage::Developing,
            default => BaseStage::Camp,
        };
    }

    /**
     * Members of the same alliance and buddies count as allies.
     */
    public function relation(PlanetService $base, PlayerService $viewer): BaseRelation
    {
        $owner = $base->getPlayer();
        if ($owner === null) {
            return BaseRelation::Neutral;
        }
        if ($owner->getId() === $viewer->getId()) {
            return BaseRelation::Own;
        }

        $alliance = $viewer->getUser()->alliance_id;
        $isAlly = ($alliance !== null && $owner->getUser()->alliance_id === $alliance)
            || $this->buddyService->areBuddies($viewer->getId(), $owner->getId());

        return $isAlly ? BaseRelation::Ally : BaseRelation::Neutral;
    }

    /**
     * Part of a plot that can be clicked.
     *
     * @param array<string, mixed> $scene
     * @param array<string, mixed> $plot
     * @return array{left: float, top: float, width: float, height: float}
     */
    private function area(array $scene, array $plot): array
    {
        return [
            'left' => $this->percent($plot['x'] + $scene['area']['x'], $scene['width']),
            'top' => $this->percent($plot['y'] + $scene['area']['y'], $scene['height']),
            'width' => $this->percent($scene['area']['width'], $scene['width']),
            'height' => $this->percent($scene['area']['height'], $scene['height']),
        ];
    }

    /**
     * Where the flag and name of a location stand.
     *
     * @param array<string, mixed> $scene
     * @param array<string, mixed> $plot
     * @return array{left: float, top: float}
     */
    private function label(array $scene, array $plot, BaseStage $stage): array
    {
        [$x, $y] = $stage === BaseStage::Free ? $scene['free_label'] : $scene['pieces'][$this->basePiece($plot, $stage)]['label'];

        return [
            'left' => $this->percent($plot['x'] + $x, $scene['width']),
            'top' => $this->percent($plot['y'] + $y, $scene['height']),
        ];
    }

    /**
     * Name of the image of a base. Complete bases have one for each kind of coast.
     *
     * @param array<string, mixed> $plot
     */
    private function basePiece(array $plot, BaseStage $stage): string
    {
        return $stage === BaseStage::Complete ? $plot['complete'] : $stage->value;
    }

    /**
     * Images of a base, from back to front.
     *
     * @param array<string, mixed> $scene
     * @param array<string, mixed> $plot
     * @return array<int, array{src: string, left: float, top: float, width: float}>
     */
    private function pieces(string $name, array $scene, array $plot, BaseStage $stage, PlanetService|null $base): array
    {
        if ($base === null || $stage === BaseStage::Free) {
            return [];
        }

        $pieces = [];
        if ($base->hasMoon() && !$base->moon()->isDestroyed()) {
            $pieces['airfield'] = $plot['airfield'] ?? [0, 0];
        }
        $pieces[$this->basePiece($plot, $stage)] = [0, 0];

        $images = [];
        foreach ($pieces as $piece => [$x, $y]) {
            $offset = $scene['pieces'][$piece];
            $images[] = [
                'src' => asset("img/regions/{$name}/{$piece}.webp"),
                'left' => $this->percent($plot['x'] + $offset['x'] + $x, $scene['width']),
                'top' => $this->percent($plot['y'] + $offset['y'] + $y, $scene['height']),
                'width' => $this->percent($offset['width'], $scene['width']),
            ];
        }

        return $images;
    }

    private function percent(float $value, float $total): float
    {
        return round(100 * $value / $total, 3);
    }
}
