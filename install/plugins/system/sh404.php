<?php
class Sh404sefExtpluginCom_k2
{

    public function __construct($option, $config)
    {

        if (JFolder::exists(JPATH_SITE . '/components/com_k2/sef_ext')) {
            JFolder::delete(JPATH_SITE . '/components/com_k2/sef_ext');
        }
    }

    private function getK2Version()
    {
        if (version_compare(JVERSION, '1.5.28', 'le')) {
            return '2.7.0';
        } else {
            $db = JFactory::getDbo();
            $query = $db->getQuery(true);
            $query->select($db->quoteName('manifest_cache'))->from($db->quoteName('#__extensions'))->where($db->quoteName('name') . ' = ' . $db->quote('com_k2'));
            $db->setQuery($query);
            $manifest = json_decode($db->loadResult());
            return $manifest->version;
        }

    }

    public function getSefPluginPath($vars)
    {

        $k2Version = $this->getK2Version();
        if (version_compare($k2Version, '3.0.0', 'ge')) {
            return dirname(__FILE__) . '/com_k2.v3.php';
        } else {
            return dirname(__FILE__) . '/com_k2.v2.php';
        }
    }

    public function getPluginType()
    {
        return Sh404sefClassBaseextplugin::TYPE_SH404SEF_ROUTER;
    }

    public function getComponentType()
    {
        return Sh404sefClassBaseextplugin::TYPE_DEFAULT;
    }

    public function getMetaPluginPath()
    {
        return null;
    }

}