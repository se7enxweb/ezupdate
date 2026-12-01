<?php
/**
 * @package eZUpdate
 * @class   eZUpdateSnapshot
 * @author  7x <info@se7enx.com>
 *
 * The state of composer.json and composer.lock before a change, so the change can be rolled back: an install or
 * update takes a snapshot first (ezupdate.php require|update --snapshot=<id>, the App Store), and a rollback puts
 * both files back and runs composer install, which brings vendor/ and the extensions to the versions of that lock.
 *
 * Each snapshot is a directory var/ezupdate/snapshots/<id>/ with composer.json, composer.lock and meta.json (id,
 * label, time, user, the installed versions). Snapshots are never removed by a rollback; [SnapshotSettings]
 * KeepSnapshots limits how many are kept.
 *
 * Local changes: composer status lists the packages installed from source whose files were changed in place. An
 * install or update can refuse to run over them, or stash them first (git stash in each package's working copy,
 * through git_manager's GitManagerWorkingCopy when it is installed).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class eZUpdateSnapshot
{
    const ID_PATTERN = '#^[A-Za-z0-9_-]{8,64}$#';

    /** What an install or update does with local changes in packages installed from source. */
    const LOCAL_CHANGES = array( 'ignore', 'refuse', 'stash' );

    /** @var string|null the directory of the snapshots (null: <root>/var/ezupdate/snapshots) */
    public static $directory = null;

    public static function directory()
    {
        return self::$directory !== null ? self::$directory : eZSys::rootDir() . '/var/ezupdate/snapshots';
    }

    public static function isId( $id )
    {
        return is_string( $id ) && preg_match( self::ID_PATTERN, $id ) === 1;
    }

    /**
     * Copies composer.json and composer.lock of $root into the snapshot $id (an existing snapshot of that id is kept
     * as it is: the first state before a run is the one to go back to).
     *
     * @return array|string the snapshot's meta data, or an error text
     */
    public static function take( $id, $label = '', $root = null )
    {
        if ( !self::isId( $id ) )
        {
            return 'Not a snapshot id: ' . $id;
        }
        $root = $root !== null ? rtrim( $root, '/' ) : eZSys::rootDir();
        $dir = self::directory() . '/' . $id;
        if ( is_file( $dir . '/meta.json' ) )
        {
            return self::fetch( $id );
        }
        if ( !is_file( $root . '/composer.json' ) )
        {
            return 'There is no composer.json in ' . $root;
        }
        if ( !is_dir( $dir ) && !@mkdir( $dir, 0775, true ) && !is_dir( $dir ) )
        {
            return 'Could not create ' . $dir;
        }
        foreach ( array( 'composer.json', 'composer.lock' ) as $file )
        {
            if ( is_file( $root . '/' . $file ) && !copy( $root . '/' . $file, $dir . '/' . $file ) )
            {
                return 'Could not copy ' . $file . ' into ' . $dir;
            }
        }
        $meta = array(
            'id'       => $id,
            'label'    => (string)$label,
            'time'     => time(),
            'user'     => self::userName(),
            'lock'     => is_file( $root . '/composer.lock' ),
            'versions' => self::lockVersions( $dir . '/composer.lock' ),
        );
        file_put_contents( $dir . '/meta.json', json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
        self::prune();
        return $meta;
    }

    /**
     * @return array|null the meta data of a snapshot
     */
    public static function fetch( $id )
    {
        if ( !self::isId( $id ) || !is_file( self::directory() . '/' . $id . '/meta.json' ) )
        {
            return null;
        }
        $meta = json_decode( (string)file_get_contents( self::directory() . '/' . $id . '/meta.json' ), true );
        return is_array( $meta ) ? $meta : null;
    }

    /** The snapshots, newest first */
    public static function fetchList( $limit = 50 )
    {
        $list = array();
        foreach ( glob( self::directory() . '/*/meta.json' ) ?: array() as $file )
        {
            $meta = json_decode( (string)file_get_contents( $file ), true );
            if ( is_array( $meta ) )
            {
                $list[] = $meta;
            }
        }
        usort( $list, function ( $a, $b ) { return $b['time'] - $a['time']; } );
        return array_slice( $list, 0, $limit );
    }

    /**
     * Puts composer.json and composer.lock of the snapshot back into $root (the current ones are kept as
     * <id>/before-rollback-<time>.json/.lock) and runs composer install.
     *
     * @param callable|null $onOutput gets Composer's output as it comes
     * @return array exit (int), output, restored (bool: the files were put back)
     */
    public static function restore( $id, $onOutput = null, $root = null, $runComposer = true )
    {
        $meta = self::fetch( $id );
        if ( $meta === null )
        {
            return array( 'exit' => 1, 'output' => 'No snapshot ' . $id, 'restored' => false );
        }
        $root = $root !== null ? rtrim( $root, '/' ) : eZSys::rootDir();
        $dir = self::directory() . '/' . $id;
        $stamp = date( 'Ymd-His' );
        foreach ( array( 'json', 'lock' ) as $ext )
        {
            if ( is_file( $root . '/composer.' . $ext ) )
            {
                copy( $root . '/composer.' . $ext, $dir . '/before-rollback-' . $stamp . '.' . $ext );
            }
        }
        if ( !copy( $dir . '/composer.json', $root . '/composer.json' ) )
        {
            return array( 'exit' => 1, 'output' => 'Could not write composer.json', 'restored' => false );
        }
        if ( !empty( $meta['lock'] ) && !copy( $dir . '/composer.lock', $root . '/composer.lock' ) )
        {
            return array( 'exit' => 1, 'output' => 'Could not write composer.lock', 'restored' => false );
        }
        if ( !$runComposer )
        {
            return array( 'exit' => 0, 'output' => '', 'restored' => true );
        }
        $manager = eZUpdateManager::getInstance();
        $arguments = array( empty( $meta['lock'] ) ? 'update' : 'install', '--ansi', '--no-progress' );
        $result = $manager->run( $arguments, null, $onOutput );
        return array( 'exit' => $result['exit'], 'output' => $result['output'], 'restored' => true );
    }

    /**
     * The package operations of Composer's output: name => install, update or remove (the lines "- Installing x",
     * "- Upgrading x", "- Downgrading x", "- Removing x", and the lock file's "- Locking x", "- Upgrading x" ...).
     */
    public static function parseOperations( $output )
    {
        $operations = array();
        foreach ( preg_split( '/\r?\n/', (string)$output ) as $line )
        {
            $line = preg_replace( '/\x1b\[[0-9;]*m/', '', $line );
            if ( preg_match( '#^\s*-\s+(Installing|Locking|Upgrading|Downgrading|Updating|Removing)\s+([a-z0-9_.-]+/[a-z0-9_.-]+)\b#i', $line, $m ) )
            {
                $verb = strtolower( $m[1] );
                $operations[strtolower( $m[2] )] = $verb === 'installing' || $verb === 'locking' ? 'install' : ( $verb === 'removing' ? 'remove' : 'update' );
            }
        }
        return $operations;
    }

    /**
     * Composer update of these packages only (with their dependencies), guarded: a dry run first, and when it would
     * also install, update or remove a package that is installed now and not in $packages (because vendor/ and the
     * lock differ elsewhere, or a dependency would move), nothing runs and the answer names those packages. This is
     * how an installation whose other packages must not be touched (a live site) installs or rolls back one package.
     *
     * @param string[] $packages the packages the run is about
     * @param array $installed name => version installed now (the lock before the change)
     * @return array exit, output, operations (name => kind), foreign (names it would touch besides)
     */
    public static function guardedUpdate( array $packages, array $installed, $onOutput = null )
    {
        $manager = eZUpdateManager::getInstance();
        $arguments = array_merge( array( 'update' ), array_values( $packages ), array( '--with-dependencies', '--no-ansi', '--no-progress' ) );
        $dry = $manager->run( array_merge( $arguments, array( '--dry-run' ) ), null, $onOutput );
        $operations = self::parseOperations( $dry['output'] );
        $foreign = array();
        foreach ( $operations as $name => $kind )
        {
            if ( !in_array( $name, $packages, true ) && isset( $installed[$name] ) )
            {
                $foreign[] = $name;
            }
        }
        if ( $dry['exit'] !== 0 || $foreign )
        {
            return array( 'exit' => $dry['exit'] !== 0 ? $dry['exit'] : 2, 'output' => $dry['output'], 'operations' => $operations, 'foreign' => $foreign );
        }
        $arguments[array_search( '--no-ansi', $arguments, true )] = '--ansi';
        $real = $manager->run( $arguments, null, $onOutput );
        return array( 'exit' => $real['exit'], 'output' => $real['output'], 'operations' => $operations, 'foreign' => array() );
    }

    /**
     * Puts a snapshot back with a guarded update of only the packages that differ between the snapshot and the lock
     * now, never a composer install of everything (see guardedUpdate()).
     *
     * @return array exit, output, restored, changed (names), foreign
     */
    public static function restoreTargeted( $id, $onOutput = null, $root = null )
    {
        $meta = self::fetch( $id );
        if ( $meta === null )
        {
            return array( 'exit' => 1, 'output' => 'No snapshot ' . $id, 'restored' => false, 'changed' => array(), 'foreign' => array() );
        }
        $root = $root !== null ? rtrim( $root, '/' ) : eZSys::rootDir();
        $now = self::lockVersions( $root . '/composer.lock' );
        $diff = self::diff( $meta['versions'], $now );
        $changed = array_values( array_unique( array_merge( array_keys( $diff['added'] ), array_keys( $diff['removed'] ), array_keys( $diff['changed'] ) ) ) );
        $files = self::restore( $id, $onOutput, $root, false );
        if ( !$files['restored'] )
        {
            return $files + array( 'changed' => $changed, 'foreign' => array() );
        }
        if ( !$changed )
        {
            return array( 'exit' => 0, 'output' => 'The lock is as in the snapshot already.', 'restored' => true, 'changed' => array(), 'foreign' => array() );
        }
        $result = self::guardedUpdate( $changed, array_diff_key( $now, array_flip( $changed ) ), $onOutput );
        return array( 'exit' => $result['exit'], 'output' => $result['output'], 'restored' => true, 'changed' => $changed, 'foreign' => $result['foreign'] );
    }

    /**
     * The packages installed from source whose files were changed in place (composer status): their paths,
     * relative to the root.
     *
     * @return array|false
     */
    public static function localChanges()
    {
        $result = eZUpdateManager::getInstance()->run( array( 'status', '--no-ansi' ), 300 );
        if ( $result['exit'] === -1 )
        {
            return false;
        }
        return self::parseStatus( $result['output'] );
    }

    /**
     * The paths of `composer status` output: the lines after "You have changes in the following dependencies:".
     */
    public static function parseStatus( $output )
    {
        $paths = array();
        $in = false;
        foreach ( preg_split( '/\r?\n/', (string)$output ) as $line )
        {
            $line = rtrim( preg_replace( '/\x1b\[[0-9;]*m/', '', $line ) );
            if ( stripos( $line, 'You have changes in the following dependencies' ) !== false )
            {
                $in = true;
                continue;
            }
            if ( !$in || $line === '' || preg_match( '/^\s/', $line ) || stripos( $line, 'Use --verbose' ) === 0 )
            {
                continue;
            }
            if ( preg_match( '#^(/\S+|[A-Za-z0-9_.-]+/\S+)#', $line, $m ) )
            {
                $paths[] = rtrim( $m[1], ':' );
            }
        }
        return array_values( array_unique( $paths ) );
    }

    /**
     * Applies the local changes policy before an install or update: ignore, refuse (an error text when there are
     * changes) or stash (git stash in each changed package).
     *
     * @param callable|null $write gets what was done, line by line
     * @return true|string true to go on, else why not
     */
    public static function handleLocalChanges( $mode, $id, $write = null )
    {
        if ( $mode === 'ignore' || $mode === '' )
        {
            return true;
        }
        if ( !in_array( $mode, self::LOCAL_CHANGES, true ) )
        {
            return 'Local changes: ignore, refuse or stash, not ' . $mode;
        }
        $paths = self::localChanges();
        if ( $paths === false )
        {
            return 'composer status could not run';
        }
        if ( !$paths )
        {
            return true;
        }
        if ( $mode === 'refuse' )
        {
            return "These packages have local changes; commit or stash them, or run with local changes stashed:\n" . implode( "\n", $paths );
        }
        if ( !class_exists( 'GitManagerWorkingCopy' ) )
        {
            return 'Stashing needs git_manager (GitManagerWorkingCopy); these packages have local changes:' . "\n" . implode( "\n", $paths );
        }
        foreach ( $paths as $path )
        {
            $absolute = $path[0] === '/' ? $path : eZSys::rootDir() . '/' . $path;
            $copy = new GitManagerWorkingCopy( $absolute, $write );
            if ( !$copy->isWorkingCopy() )
            {
                return $path . ' has local changes but is not a git working copy';
            }
            $stash = $copy->stash( 'ezupdate: before run ' . $id );
            if ( $stash === false )
            {
                return $copy->error;
            }
            if ( $write )
            {
                call_user_func( $write, 'Stashed the local changes of ' . $path . ' as ' . $stash );
            }
        }
        return true;
    }

    /**
     * name => version of a composer.lock.
     */
    public static function lockVersions( $file )
    {
        $lock = is_file( $file ) ? json_decode( (string)file_get_contents( $file ), true ) : null;
        $versions = array();
        foreach ( array( 'packages', 'packages-dev' ) as $section )
        {
            foreach ( isset( $lock[$section] ) && is_array( $lock[$section] ) ? $lock[$section] : array() as $package )
            {
                if ( isset( $package['name'], $package['version'] ) )
                {
                    $versions[strtolower( $package['name'] )] = (string)$package['version'];
                }
            }
        }
        ksort( $versions );
        return $versions;
    }

    /**
     * What changed between two name => version lists: hash added, removed, changed (name => array( from, to )).
     */
    public static function diff( array $before, array $after )
    {
        $diff = array( 'added' => array(), 'removed' => array(), 'changed' => array() );
        foreach ( $after as $name => $version )
        {
            if ( !isset( $before[$name] ) )
            {
                $diff['added'][$name] = $version;
            }
            elseif ( $before[$name] !== $version )
            {
                $diff['changed'][$name] = array( $before[$name], $version );
            }
        }
        foreach ( $before as $name => $version )
        {
            if ( !isset( $after[$name] ) )
            {
                $diff['removed'][$name] = $version;
            }
        }
        return $diff;
    }

    private static function prune()
    {
        $keep = 30;
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'ezupdate.ini' );
            if ( $ini->hasVariable( 'SnapshotSettings', 'KeepSnapshots' ) )
            {
                $keep = max( 1, (int)$ini->variable( 'SnapshotSettings', 'KeepSnapshots' ) );
            }
        }
        $list = self::fetchList( 100000 );
        foreach ( array_slice( $list, $keep ) as $meta )
        {
            $dir = self::directory() . '/' . $meta['id'];
            foreach ( glob( $dir . '/*' ) ?: array() as $file )
            {
                unlink( $file );
            }
            @rmdir( $dir );
        }
    }

    private static function userName()
    {
        if ( PHP_SAPI === 'cli' )
        {
            $info = function_exists( 'posix_getpwuid' ) ? posix_getpwuid( posix_geteuid() ) : false;
            return 'cli:' . ( $info ? $info['name'] : get_current_user() );
        }
        $user = class_exists( 'eZUser' ) ? eZUser::currentUser() : null;
        return $user ? (string)$user->attribute( 'login' ) : '';
    }
}
