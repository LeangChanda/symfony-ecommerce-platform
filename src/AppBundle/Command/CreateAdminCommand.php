<?php

namespace AppBundle\Command;

use AppBundle\Entity\User;
use AppBundle\Service\UserManager;
use AppBundle\Util\PasswordRules;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CreateAdminCommand extends Command
{
    private $userManager;
    private $validator;

    public function __construct(UserManager $userManager, ValidatorInterface $validator)
    {
        $this->userManager = $userManager;
        $this->validator = $validator;

        parent::__construct();
    }

    protected function configure()
    {
        $this
            ->setName('app:create-admin')
            ->setDescription('Creates an administrator account.')
            ->addArgument('email', InputArgument::REQUIRED, 'Email address (used to log in)')
            ->addArgument('firstName', InputArgument::REQUIRED, 'First name')
            ->addArgument('lastName', InputArgument::REQUIRED, 'Last name');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $question = new Question('Password (hidden): ');
        $question->setHidden(true);
        $question->setHiddenFallback(true);
        $plainPassword = $this->getHelper('question')->ask($input, $output, $question);

        $passwordErrors = $this->validator->validate($plainPassword, PasswordRules::constraints());

        $user = new User();
        $user->setEmail($input->getArgument('email'));
        $user->getProfile()->setFirstName($input->getArgument('firstName'));
        $user->getProfile()->setLastName($input->getArgument('lastName'));
        $user->setPlainPassword($plainPassword);

        $userErrors = $this->validator->validate($user);

        $messages = [];
        foreach ([$passwordErrors, $userErrors] as $errors) {
            foreach ($errors as $error) {
                $messages[] = $error->getMessage();
            }
        }

        if ($messages) {
            $output->writeln('<error>Admin was not created:</error>');
            foreach ($messages as $message) {
                $output->writeln(' - ' . $message);
            }

            return 1;
        }

        $this->userManager->register($user, [User::ROLE_ADMIN]);

        $output->writeln('<info>Administrator ' . $user->getEmail() . ' created.</info>');

        return 0;
    }
}