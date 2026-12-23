<?php

namespace App\Controllers;

use App\Core\AppController;
use App\Http\FileResponse;
use App\Models\Sheet;
use App\Models\Song;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Súbory s notami: zobrazenie, stiahnutie a zmazanie. Nahrávajú sa cez formulár piesne (SongController::save).
 * Vytvorené s pomocou AI (Claude).
 */
class SheetController extends AppController
{
    /** Zobraziť a stiahnuť noty verejnej piesne môže každý, mazať iba prihlásený používateľ. */
    public function authorize(Request $request, string $action): bool
    {
        // PHP nerozlišuje veľkosť písmen v názvoch metód, preto sa porovnáva malými
        return strtolower($action) !== 'delete' || $this->user->isLoggedIn();
    }

    /** Samostatný zoznam nôt neexistuje, noty sú na detaile piesne. */
    public function index(Request $request): Response
    {
        return $this->redirect($this->url('song.index'));
    }

    /** Obrázok s notami na zobrazenie v stránke. */
    public function show(Request $request): Response
    {
        $sheet = $this->getSheetOr404((int)$request->value('id'));
        $this->requireVisible($sheet->getSong());
        return new FileResponse($sheet->getPath(), $sheet->getName(), $sheet->getType(), false);
    }

    /** Stiahnutie všetkých nôt piesne: jeden súbor priamo, viac súborov ako ZIP. */
    public function download(Request $request): Response
    {
        $song = Song::getOne((int)$request->value('songId'));
        if ($song === null) {
            throw new HttpException(404);
        }
        $this->requireVisible($song);
        // súbor, ktorý na disku chýba, sa preskočí
        $sheets = [];
        foreach ($song->getSheets() as $sheet) {
            if (is_file($sheet->getPath())) {
                $sheets[] = $sheet;
            }
        }
        if (count($sheets) === 0) {
            throw new HttpException(404);
        }
        if (count($sheets) === 1) {
            return new FileResponse($sheets[0]->getPath(), $sheets[0]->getName(), $sheets[0]->getType(), true);
        }

        // server nemá rozšírenie zip, archív preto vytvára trieda PharData, ktorá je súčasťou PHP
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'noty-' . bin2hex(random_bytes(8)) . '.zip';
        $zip = new \PharData($path);
        foreach ($sheets as $i => $sheet) {
            $zip->addFile($sheet->getPath(), 'strana-' . ($i + 1) . '.' . Sheet::TYPES[$sheet->getType()]);
        }
        unset($zip);
        return new FileResponse($path, $song->getTitle() . '.zip', 'application/zip', true, true);
    }

    /** Zmazanie súboru s notami, povolené len metódou POST vlastníkovi piesne alebo administrátorovi. */
    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $sheet = Sheet::getOne((int)$request->post('id'));
        if ($sheet === null) {
            throw new HttpException(404);
        }
        $song = $sheet->getSong();
        if (!$song->canBeDeletedBy($this->user)) {
            throw new HttpException(403);
        }
        $sheet->delete();
        // administrátor cudziu pieseň neupravuje, noty maže z jej detailu
        if (!$song->isOwnedBy($this->user)) {
            return $this->redirect($this->url('song.detail', ['id' => $song->getId()]));
        }
        $from = $request->post('from') === 'detail' ? 'detail' : 'index';
        return $this->redirect($this->url('song.edit', ['id' => $sheet->getSongId(), 'from' => $from]));
    }

    /** Noty súkromnej piesne smie vidieť iba jej vlastník, inak chyba 403. */
    private function requireVisible(Song $song): void
    {
        if (!$song->isVisibleTo($this->user)) {
            throw new HttpException(403);
        }
    }

    private function getSheetOr404(int $id): Sheet
    {
        $sheet = Sheet::getOne($id);
        if ($sheet === null || !is_file($sheet->getPath())) {
            throw new HttpException(404);
        }
        return $sheet;
    }
}
