<?php

namespace CraftCms\Revamp\Steps;

use CraftCms\Revamp\ConfigObjectUpdater;
use CraftCms\Revamp\CraftConfigUpdater;
use CraftCms\Revamp\NextStepSection;
use CraftCms\Revamp\Project;
use Laravel\Prompts\Support\Logger;

/**
 * Moves general config settings that Craft 6 renamed into config objects, such as `maxGraphqlDepth` into `gql`.
 * The old names still work, but log deprecation warnings.
 */
class MoveSettingsIntoConfigObjects implements Step
{
    public function label(Project $project): string
    {
        return 'Moving general config settings into config objects';
    }

    public function shouldRun(Project $project): bool
    {
        $updater = new ConfigObjectUpdater;

        foreach ($this->files($project) as $file) {
            if ($updater->remainingSettings(file_get_contents($project->path("config/craft/$file"))) !== []) {
                return true;
            }
        }

        return false;
    }

    public function run(Project $project, Logger $logger): void
    {
        $updater = new ConfigObjectUpdater;
        $remainingSettings = [];
        $dynamicSettingFiles = [];

        foreach ($this->files($project) as $file) {
            $filePath = $project->path("config/craft/$file");
            $original = file_get_contents($filePath);
            [$contents, $moved, $hasDynamicSettings] = $updater->update($original);

            // Never write a file we broke, as in UpdateGeneralConfig
            if ($contents !== $original && CraftConfigUpdater::isValidPhp($original) && ! CraftConfigUpdater::isValidPhp($contents)) {
                $logger->warning("config/craft/$file couldn’t be updated safely, so it was left as-is.");
                $contents = $original;
                $moved = [];
            }

            if ($contents !== $original) {
                file_put_contents($filePath, $contents);
            }

            if ($moved !== []) {
                $groups = array_unique(array_map(fn (string $setting) => strstr(ConfigObjectUpdater::newName($setting), '.', true), $moved));
                $logger->success(sprintf(
                    'Moved %d %s in config/craft/%s into the %s config %s',
                    count($moved),
                    count($moved) === 1 ? 'setting' : 'settings',
                    $file,
                    implode(', ', $groups),
                    count($groups) === 1 ? 'object' : 'objects',
                ));
            }

            $remaining = $updater->remainingSettings($contents);
            if ($remaining !== []) {
                $remainingSettings["config/craft/$file"] = $remaining;
            }

            if ($hasDynamicSettings) {
                $dynamicSettingFiles[] = "config/craft/$file";
            }
        }

        if ($remainingSettings !== [] || $dynamicSettingFiles !== []) {
            $logger->warning('Some settings need to be moved into config objects by hand. See the next steps.');
        }

        foreach ($remainingSettings as $file => $settings) {
            $setting = array_key_first($settings);

            $project->suggest(NextStepSection::GeneralConfig, sprintf(
                'Move %s in %s into config objects. The old names still work, but log deprecation warnings. For example, replace <options=bold>%s</> with <options=bold>%s</>',
                implode(', ', array_map(
                    fn (string $old, string $new) => "<options=bold>$old</> (now <options=bold>$new</>)",
                    array_keys($settings),
                    $settings,
                )),
                $file,
                $setting,
                ConfigObjectUpdater::example($setting),
            ));
        }

        if ($dynamicSettingFiles !== []) {
            $project->suggest(NextStepSection::GeneralConfig, sprintf(
                'Check the settings set with dynamic keys or spread arrays in %s, and move the ones Craft 6 renamed into config objects. For example, replace <options=bold>maxGraphqlDepth</> with <options=bold>%s</>',
                implode(', ', $dynamicSettingFiles),
                ConfigObjectUpdater::example('maxGraphqlDepth'),
            ));
        }
    }

    /**
     * @return string[]
     */
    private function files(Project $project): array
    {
        return array_values(array_filter(
            UpdateGeneralConfig::FILES,
            fn (string $file) => file_exists($project->path("config/craft/$file")),
        ));
    }
}
