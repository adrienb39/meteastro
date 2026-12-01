<?php

namespace App\Entity;

use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'meteorologie')]
class Meteorologie
{
    public const TYPE = 'meteorologie';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'title', type: 'string', length: 100)]
    private string $title = '';

    #[ORM\Column(name: 'title_contenu', type: 'string', length: 100)]
    private string $titleContenu = '';

    #[ORM\Column(name: 'contenu', type: 'string')]
    private string $contenu = '';

    #[ORM\Column(name: 'filename', type: 'string', length: 200)]
    private string $filename = '';

    #[ORM\Column(name: 'background_img', type: 'string', length: 255, nullable: true)]
    private ?string $backgroundImg = null;

    #[ORM\Column(name: 'gallery_images', type: 'string', nullable: true)]
    private ?string $galleryImages = null;

    #[ORM\Column(name: 'music_file', type: 'string', nullable: true)]
    private ?string $musicFile = null;

    #[ORM\Column(name: 'show_images', type: 'boolean')]
    private bool $showImages = true;

    #[ORM\Column(name: 'enable_music', type: 'boolean')]
    private bool $enableMusic = true;

    #[ORM\Column(name: 'background_mode', type: 'string', length: 20)]
    private string $backgroundMode = 'animated';

    #[ORM\Column(name: 'hud_feed_id', type: 'string', length: 100, nullable: true)]
    private ?string $hudFeedId = null;

    #[ORM\Column(name: 'verified', type: 'boolean')]
    private bool $verified = false;

    #[ORM\Column(name: 'moderation_status', type: 'string', length: 20, options: ['default' => 'pending'])]
    private string $moderationStatus = 'pending';

    #[ORM\Column(name: 'rejection_reason', type: 'text', nullable: true)]
    private ?string $rejectionReason = null;

    #[ORM\Column(name: 'reviewed_at', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $reviewedAt = null;

    #[ORM\Column(name: 'reviewed_by', type: 'integer', nullable: true)]
    private ?int $reviewedBy = null;

    #[ORM\Column(name: 'date_meteorologie', type: 'datetime')]
    private DateTimeInterface $dateMeteorologie;

    /** Écriture : passe par la relation $user. */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'id_users', referencedColumnName: 'id_users')]
    private ?User $user = null;

    /**
     * Lecture seule : même colonne que $user, exposée en entier pour
     * findBy(['userId' => ...]) et getUserId() sans charger l'utilisateur.
     */
    #[ORM\Column(name: 'id_users', type: 'integer', nullable: true, insertable: false, updatable: false)]
    private ?int $userId = null;

    public function __construct()
    {
        $this->dateMeteorologie = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** Type de contenu, utilisé par ContenuController::index(). */
    public function getType(): string
    {
        return self::TYPE;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getTitleContenu(): string
    {
        return $this->titleContenu;
    }

    public function setTitleContenu(string $titleContenu): void
    {
        $this->titleContenu = $titleContenu;
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): void
    {
        $this->contenu = $contenu;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    /** La colonne n'est pas nullable : null (aucun fichier) est stocké comme chaîne vide. */
    public function setFilename(?string $filename): void
    {
        $this->filename = $filename ?? '';
    }

    public function getBackgroundImg(): ?string
    {
        return $this->backgroundImg;
    }

    public function setBackgroundImg(?string $backgroundImg): void
    {
        $this->backgroundImg = $backgroundImg;
    }

    public function getGalleryImages(): ?string
    {
        return $this->galleryImages;
    }

    public function setGalleryImages(?string $galleryImages): void
    {
        $this->galleryImages = $galleryImages;
    }

    public function getMusicFile(): ?string
    {
        return $this->musicFile;
    }

    public function setMusicFile(?string $musicFile): void
    {
        $this->musicFile = $musicFile;
    }

    public function getShowImages(): bool
    {
        return $this->showImages;
    }

    public function setShowImages(bool|int $showImages): void
    {
        $this->showImages = (bool) $showImages;
    }

    public function getEnableMusic(): bool
    {
        return $this->enableMusic;
    }

    public function setEnableMusic(bool|int $enableMusic): void
    {
        $this->enableMusic = (bool) $enableMusic;
    }

    public function getBackgroundMode(): string
    {
        return $this->backgroundMode;
    }

    public function setBackgroundMode(string $backgroundMode): void
    {
        $this->backgroundMode = $backgroundMode;
    }

    public function getHudFeedId(): ?string
    {
        return $this->hudFeedId;
    }

    public function setHudFeedId(?string $hudFeedId): void
    {
        $this->hudFeedId = ($hudFeedId === null || $hudFeedId === '') ? null : $hudFeedId;
    }

    public function getVerified(): bool
    {
        return $this->verified;
    }

    /**
     * Accepte un booléen ou l'ancien format 'o'/'n' : ContenuController appelle
     * setVerified('n'), qui serait sinon converti en true (contenu publié sans modération).
     */
    public function setVerified(bool|int|string $verified): void
    {
        $this->verified = \is_string($verified)
            ? \in_array(strtolower(trim($verified)), ['o', 'y', 'oui', 'yes', '1', 'true'], true)
            : (bool) $verified;
    }

    public function getModerationStatus(): string
    {
        return $this->moderationStatus;
    }

    public function setModerationStatus(string $moderationStatus): void
    {
        if (!\in_array($moderationStatus, ['pending', 'approved', 'rejected'], true)) {
            throw new \InvalidArgumentException('Statut de modération invalide.');
        }

        $this->moderationStatus = $moderationStatus;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function setRejectionReason(?string $rejectionReason): void
    {
        $this->rejectionReason = $rejectionReason;
    }

    public function getReviewedAt(): ?DateTimeInterface
    {
        return $this->reviewedAt;
    }

    public function setReviewedAt(?DateTimeInterface $reviewedAt): void
    {
        $this->reviewedAt = $reviewedAt;
    }

    public function getReviewedBy(): ?int
    {
        return $this->reviewedBy;
    }

    public function setReviewedBy(?int $reviewedBy): void
    {
        $this->reviewedBy = $reviewedBy;
    }

    public function getDateMeteorologie(): DateTimeInterface
    {
        return $this->dateMeteorologie;
    }

    public function getDateFormatted(string $format = 'd/m/Y'): string
{
    return $this->dateMeteorologie->format($format);
}

    public function setDateMeteorologie(DateTimeInterface $dateMeteorologie): void
    {
        $this->dateMeteorologie = $dateMeteorologie;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): void
    {
        $this->user = $user;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }
}