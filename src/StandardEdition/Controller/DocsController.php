<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use League\CommonMark\GithubFlavoredMarkdownConverter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

#[Route('/docs')]
class DocsController extends AbstractController
{
    private const SUPPORTED_LOCALES = array('de', 'en');

    #[Route('/{slug}', name: 'app_docs', defaults: array('slug' => '01-about-dyddit'), methods: array('GET'))]
    public function show(string $slug, Request $request, \Symfony\Contracts\Translation\TranslatorInterface $translator): Response
    {
        $locale = $this->resolveDocLocale($request);
        $request->setLocale($locale);
        $translator->setLocale($locale);
        $baseDir = $this->getParameter('kernel.project_dir') . '/docs/manual/' . $locale;

        if (!is_dir($baseDir)) {
            $locale = 'de';
            $baseDir = $this->getParameter('kernel.project_dir') . '/docs/manual/de';
        }

        # $files = glob($baseDir . '/*.md') ?: array();
        # sort($files);
        $files = array($baseDir . '/01-about-dyddit.md',
        	$baseDir . '/02-installation.md',
        	$baseDir . '/02-installation-1-zip.md',
        	$baseDir . '/02-installation-2-clone.md',
        	$baseDir . '/02-installation-3-docker.md',
        	$baseDir . '/02-installation-4-systemd.md',
        	$baseDir . '/02-installation-apache.md',
        	$baseDir . '/02-installation-nginx.md',
        	$baseDir . '/03-backend.md',
        	$baseDir . '/04-timetracking.md',
        	);
         # print_r($files);

        $chapters = array();
        $activeSlug = basename($slug, '.md');
        $prefixMatchSlug = null;
        $requestedPrefix = substr($activeSlug, 0, 3);

        foreach ($files as $file) {
            $fileSlug = basename($file, '.md');
            $raw = (string) file_get_contents($file);
            preg_match('/^#\s+(.+)$/m', $raw, $matches);
            $title = isset($matches[1]) ? trim($matches[1]) : $fileSlug;

            $chapters[$fileSlug] = array(
                'title' => $title,
                'file' => $file,
            );

            if ($prefixMatchSlug === null && $requestedPrefix !== '' && str_starts_with($fileSlug, $requestedPrefix)) {
                $prefixMatchSlug = $fileSlug;
            }
        }

        if (!isset($chapters[$activeSlug])) {
            if ($prefixMatchSlug !== null) {
                $activeSlug = $prefixMatchSlug;
            } elseif (!empty($chapters)) {
                $activeSlug = (string) array_key_first($chapters);
            }
        }

        $markdown = isset($chapters[$activeSlug]) ? (string) file_get_contents($chapters[$activeSlug]['file']) : '';
        $currentTitle = $chapters[$activeSlug]['title'] ?? '';

        $converter = new GithubFlavoredMarkdownConverter(array(
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ));

        return $this->render('docs/show.html.twig', array(
            'chapters' => $chapters,
            'current_slug' => $activeSlug,
            'current_title' => $currentTitle,
            'doc_locale' => $locale,
            'content' => $converter->convert($markdown)->getContent(),
        ));
    }

    private function resolveDocLocale(Request $request): string
    {
        $queryLang = strtolower(trim((string) $request->query->get('lang', '')));
        if (in_array($queryLang, self::SUPPORTED_LOCALES, true)) {
            if ($request->hasSession()) {
                $request->getSession()->set('_doc_locale', $queryLang);
            }
            return $queryLang;
        }

        if ($request->hasSession()) {
            $sessionLang = (string) $request->getSession()->get('_doc_locale', '');
            if (in_array($sessionLang, self::SUPPORTED_LOCALES, true)) {
                return $sessionLang;
            }
        }

        $user = $this->getUser();
        if ($user instanceof User && in_array($user->getPreferredLocale(), self::SUPPORTED_LOCALES, true)) {
            return $user->getPreferredLocale();
        }

        $reqLocale = $request->getLocale();
        return in_array($reqLocale, self::SUPPORTED_LOCALES, true) ? $reqLocale : 'de';
    }
}
