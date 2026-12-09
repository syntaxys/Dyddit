<?php

namespace Syntaxys\Dyddit\StandardEdition\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;

#[AsCommand(
    name: 'dyddit:admin:recovery',
    description: 'Lists administrators and generates a time-limited emergency recovery link to register a new passkey.',
)]
class AdminRecoveryCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire('%env(APP_URL)%')]
        private readonly string $appUrl,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Dyddit Emergency Admin Recovery');

        $allUsers = $this->userRepository->findAll();
        $admins = array_values(array_filter(
            $allUsers,
            static fn (User $user): bool => $user->isSuperAdmin() || $user->isAdmin()
        ));

        if (empty($admins)) {
            $io->error('No administrator accounts found in the database. Open /setup in your browser to create the initial admin.');
            return Command::FAILURE;
        }

        $rows = [];
        $adminsById = [];
        foreach ($admins as $admin) {
            $id = (string) $admin->getId();
            $adminsById[$id] = $admin;
            $rows[] = [
                $id,
                $admin->getDisplayName(),
                $admin->getEmail(),
                $admin->isSuperAdmin() ? 'ROLE_SUPER_ADMIN (root)' : 'ROLE_ADMIN',
            ];
        }

        $io->table(['ID', 'Name', 'Email', 'Role'], $rows);

        $targetAdmin = $admins[0];
        if (count($admins) > 1) {
            $selectedId = $io->ask(
                'Enter the ID of the administrator account to recover',
                null,
                static function (?string $value) use ($adminsById): string {
                    $value = trim((string) $value);
                    if ($value === '' || !isset($adminsById[$value])) {
                        throw new \RuntimeException(sprintf(
                            'Invalid ID "%s". Please enter one of: %s',
                            $value,
                            implode(', ', array_keys($adminsById))
                        ));
                    }

                    return $value;
                }
            );

            $targetAdmin = $adminsById[$selectedId];
        }

        if (!$io->confirm(sprintf(
            'Generate 15-minute recovery link for %s <%s> (ID: %s)?',
            $targetAdmin->getDisplayName(),
            $targetAdmin->getEmail(),
            $targetAdmin->getId()
        ), false)) {
            $io->warning('Recovery aborted.');
            return Command::SUCCESS;
        }

        $token = bin2hex(random_bytes(24));
        $expiresAt = new \DateTimeImmutable('+15 minutes');

        $targetAdmin->setRecoveryToken($token);
        $targetAdmin->setRecoveryExpiresAt($expiresAt);
        $this->userRepository->save($targetAdmin);

        $relativePath = $this->urlGenerator->generate('app_recovery', ['token' => $token]);
        $recoveryUrl = rtrim($this->appUrl, '/') . $relativePath;

        $io->success(sprintf(
            'One-time recovery link generated for %s (%s). Valid for 15 minutes until %s:',
            $targetAdmin->getDisplayName(),
            $targetAdmin->getEmail(),
            $expiresAt->format('H:i:s')
        ));
        $io->writeln($recoveryUrl);
        $io->newLine();
        $io->note('Open this URL in your browser to update your email address (if needed) and register a new passkey.');

        return Command::SUCCESS;
    }
}
