<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\SyncOrgRepositories;
use App\Github\BackfillRepository;
use App\Github\RateLimit;
use App\Models\GithubRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Saloon\Exceptions\Request\RequestException;
use Throwable;

final class BackfillGithubCommand extends Command
{
    protected $signature = 'github:backfill {repo? : owner/repo específico (default: todos os repos da org)} {--full : Ignora last_backfilled_at e varre tudo}';

    protected $description = 'Faz backfill do histórico de contribuições dos repositórios da org he4rt';

    public function handle(BackfillRepository $backfill, SyncOrgRepositories $syncRepos): int
    {
        $repoArg = $this->argument('repo');
        $full = (bool) $this->option('full');

        if (is_string($repoArg)) {
            $repositories = GithubRepository::query()->where('full_name', $repoArg)->get();
        } else {
            $this->info('Sincronizando repositórios da org…');
            $syncRepos->execute();
            $repositories = GithubRepository::query()->enabled()->get();
        }

        if ($repositories->isEmpty()) {
            $this->warn('Nenhum repositório para backfill.');

            return self::SUCCESS;
        }

        $rateLimited = false;

        foreach ($repositories as $repository) {
            $this->line("  <info>{$repository->full_name}</info>");

            try {
                $backfill->execute($repository, full: $full);
            } catch (RequestException $exception) {
                if (RateLimit::matches($exception)) {
                    $this->warn('  ⏳ rate limit'.RateLimit::resetHint($exception));
                    $rateLimited = true;

                    break;
                }

                $this->error('  ✗ '.$exception->getMessage());

                continue;
            } catch (Throwable $throwable) {
                $this->error('  ✗ '.$throwable->getMessage());

                continue;
            }

            $repository->update(['last_backfilled_at' => Date::now()]);
            $this->line('  ✓ ok');
        }

        if ($rateLimited) {
            $this->warn('Rate limit atingido. Dados coletados foram salvos; rode novamente após o reset.');

            return self::FAILURE;
        }

        $this->info('Backfill concluído.');

        return self::SUCCESS;
    }
}
