<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\InventoryDrop;
use App\Entity\Item;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class GameAdminController extends AbstractController
{
    #[Route('/', name: 'game_admin', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $players = $em->getRepository(Player::class)->findBy([], ['level' => 'DESC']);
        $items = $em->getRepository(Item::class)->findBy([], ['price' => 'DESC']);
        $drops = $em->getRepository(InventoryDrop::class)->findBy([], ['id' => 'DESC']);

        return $this->render('game_admin/index.html.twig', [
            'players' => $players,
            'items' => $items,
            'drops' => $drops,
            'errors' => [],
        ]);
    }

    #[Route('/player/create', name: 'player_create', methods: ['POST'])]
    public function createPlayer(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $player = new Player();
        $player->setNickname(trim((string) $request->request->get('nickname', '')));
        $player->setLevel((int) $request->request->get('level', 1));

        $violations = $validator->validate($player);
        if (count($violations) > 0) {
            return $this->renderWithErrors($em, $violations);
        }

        $em->persist($player);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/item/create', name: 'item_create', methods: ['POST'])]
    public function createItem(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $item = new Item();
        $item->setName(trim((string) $request->request->get('name', '')));
        $item->setRarity((string) $request->request->get('rarity', 'Обычный'));
        $item->setPrice((int) $request->request->get('price', 0));

        $violations = $validator->validate($item);
        if (count($violations) > 0) {
            return $this->renderWithErrors($em, $violations);
        }

        $em->persist($item);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/inventory/give', name: 'inventory_give', methods: ['POST'])]
    public function giveItems(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $playerId = (int) $request->request->get('player_id', 0);
        $itemIds = $request->request->all('item_ids');

        $player = $em->getRepository(Player::class)->find($playerId);

        $drop = new InventoryDrop();
        $drop->setPlayer($player);

        foreach ($itemIds as $itemId) {
            $item = $em->getRepository(Item::class)->find((int) $itemId);
            if ($item !== null) {
                $drop->addItem($item);
            }
        }

        $violations = $validator->validate($drop);
        if (count($violations) > 0) {
            return $this->renderWithErrors($em, $violations);
        }

        $em->persist($drop);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/seed', name: 'game_seed', methods: ['GET'])]
    public function seed(EntityManagerInterface $em): Response
    {
        $em->createQuery('DELETE FROM App\Entity\InventoryDrop')->execute();
        $em->createQuery('DELETE FROM App\Entity\Item')->execute();
        $em->createQuery('DELETE FROM App\Entity\Player')->execute();

        $p1 = (new Player())->setNickname('ShadowHunter')->setLevel(42);
        $p2 = (new Player())->setNickname('LightMage')->setLevel(15);
        $p3 = (new Player())->setNickname('NoobMaster')->setLevel(1);

        $i1 = (new Item())->setName('Ржавый кинжал')->setRarity('Обычный')->setPrice(50);
        $i2 = (new Item())->setName('Эльфийский лук')->setRarity('Редкий')->setPrice(1200);
        $i3 = (new Item())->setName('Клинок Дракона')->setRarity('Легендарный')->setPrice(15000);
        $i4 = (new Item())->setName('Зелье маны')->setRarity('Обычный')->setPrice(100);

        foreach ([$p1, $p2, $p3, $i1, $i2, $i3, $i4] as $entity) {
            $em->persist($entity);
        }

        $drop1 = (new InventoryDrop())->setPlayer($p1)->addItem($i3)->addItem($i4);
        $drop2 = (new InventoryDrop())->setPlayer($p2)->addItem($i2)->addItem($i4);
        $drop3 = (new InventoryDrop())->setPlayer($p3)->addItem($i1);

        foreach ([$drop1, $drop2, $drop3] as $drop) {
            $em->persist($drop);
        }

        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    private function renderWithErrors(EntityManagerInterface $em, iterable $violations): Response
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = $violation->getMessage();
        }

        return $this->render('game_admin/index.html.twig', [
            'players' => $em->getRepository(Player::class)->findBy([], ['level' => 'DESC']),
            'items' => $em->getRepository(Item::class)->findBy([], ['price' => 'DESC']),
            'drops' => $em->getRepository(InventoryDrop::class)->findBy([], ['id' => 'DESC']),
            'errors' => $errors,
        ]);
    }
}
